<?php

namespace App\Http\Controllers;

use App\Jobs\BuildReportExport;
use App\Services\AccessService;
use App\Services\AuditService;
use App\Services\GlobalPalette;
use App\Services\RecommendationAgeSla;
use App\Services\SettingsService;
use App\Support\DateTime;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperationsController extends Controller
{
    public function __construct(private AccessService $access, private AuditService $audit, private SettingsService $settings) {}

    public function index(Request $request): Response
    {
        $this->access->authorize($request->user(), 'monitoring.view');
        $checks = [];
        $now = now()->toIso8601String();
        try {
            DB::select('SELECT 1');
            $checks[] = ['name' => 'PostgreSQL', 'status' => 'ok', 'checked_at' => $now, 'details' => 'Koneksi database berhasil.'];
        } catch (\Throwable) {
            $checks[] = ['name' => 'PostgreSQL', 'status' => 'failed', 'checked_at' => $now, 'details' => 'Koneksi gagal. Periksa log operasional.'];
        }
        $checks[] = ['name' => 'Penyimpanan', 'status' => is_writable(storage_path('app/private')) ? 'ok' : 'failed', 'checked_at' => $now, 'details' => 'Pemeriksaan hak tulis penyimpanan privat.'];
        foreach (['worker' => 'Worker', 'scheduler' => 'Scheduler', 'queue_probe' => 'Probe antrean'] as $name => $label) {
            $last = null;
            try {
                $last = Cache::get('sip-tuntas.heartbeat.'.$name);
                $fresh = is_string($last) && Carbon::parse($last)->gt(now()->subMinutes(5)) && Carbon::parse($last)->lte(now());
                $status = $fresh ? 'ok' : 'stale';
                $details = $fresh ? 'Heartbeat tersedia.' : 'Heartbeat belum tersedia atau lebih lama dari lima menit.';
            } catch (\Throwable) {
                $status = 'unknown';
                $last = null;
                $details = 'Heartbeat tidak dapat dibaca. Periksa layanan cache.';
            }
            if ($name === 'queue_probe') {
                $details = 'Waktu terakhir job probe selesai melalui worker. '.$details;
                if (in_array(config('queue.connections.'.config('queue.default').'.driver'), ['sync', 'null', 'deferred', 'background'], true)) {
                    $status = 'unknown';
                    $details = 'Probe memerlukan koneksi antrean asinkron, bukan sync atau null.';
                }
            }
            $checks[] = ['name' => $label, 'status' => $status, 'checked_at' => $last, 'details' => $details];
        }

        $applicationErrors = null;
        $metrics = ['failed_jobs' => null, 'queue_pending' => null, 'audit_events' => null, 'oldest_job_age_seconds' => null, 'latest_failed_at' => null];
        $databaseAvailable = $checks[0]['status'] === 'ok';
        if ($databaseAvailable) {
            try {
                $applicationErrors = DB::table('monitoring_checks')->where('check_code', 'application_errors')->latest('checked_at')->first();
                $metrics['failed_jobs'] = DB::table('failed_jobs')->count();
                $metrics['latest_failed_at'] = DB::table('failed_jobs')->max('failed_at');
                $queueConfig = config('queue.connections.'.config('queue.default'), []);
                if (($queueConfig['driver'] ?? null) === 'database') {
                    $connection = $queueConfig['connection'] ?? null;
                    $jobs = DB::connection($connection)->table($queueConfig['table'] ?? 'jobs');
                    $metrics['queue_pending'] = (clone $jobs)->count();
                    $oldest = $jobs->min('created_at');
                    $metrics['oldest_job_age_seconds'] = $oldest === null ? null : max(0, now()->getTimestamp() - (int) $oldest);
                }
                $metrics['audit_events'] = DB::table('audit_logs')->where('occurred_at', '>=', now()->startOfDay())->count();
            } catch (\Throwable) {
                $databaseAvailable = false;
                $applicationErrors = null;
                $metrics = array_fill_keys(array_keys($metrics), null);
                $checks[0]['status'] = 'failed';
                $checks[0]['details'] = 'Pembacaan data monitoring gagal. Periksa log operasional.';
            }
        }
        $errorStatus = 'unknown';
        if ($databaseAvailable && $applicationErrors) {
            try {
                $errorStatus = $applicationErrors->expires_at && Carbon::parse($applicationErrors->expires_at)->gt(now())
                    ? $applicationErrors->status : 'stale';
            } catch (\Throwable) {
                $errorStatus = 'unknown';
            }
        }
        $checks[] = ['name' => 'Ambang error aplikasi', 'status' => $errorStatus, 'checked_at' => $applicationErrors->checked_at ?? null, 'details' => 'Hasil hanya berlaku hingga waktu kedaluwarsa. Pemeriksaan membaca maksimal 1 MiB log terbaru hari ini.'];

        return Inertia::render('Operations/Index', DateTime::payload(['checks' => $checks, 'metrics' => $metrics]));
    }

    private function auditQuery(Request $request): Builder
    {
        $q = DB::table('audit_logs');
        $a = $this->access->assignment($request->user());
        abort_unless($a !== null, 403);
        if ($a->scope_type !== 'global') {
            $ids = $this->access->findings($request->user())->select('findings.id');
            $unitIds = [$a->scope_unit_id];
            $assignmentTypes = [$a->scope_type];
            if ($a->scope_type === 'audited_eselon1') {
                $unitIds = DB::table('organizational_units')->where('parent_id', $a->scope_unit_id)
                    ->where('organization_level', 'eselon2')->pluck('id')->push($a->scope_unit_id)->all();
                $assignmentTypes = ['audited_eselon1', 'audited_eselon2'];
            }
            $authAssignments = DB::table('user_access_assignments')->select('id')
                ->whereIn('scope_unit_id', $unitIds)->whereIn('scope_type', $assignmentTypes);
            $q->where(function ($scope) use ($ids, $a, $authAssignments) {
                $scope->where(function ($sub) use ($ids, $a) {
                    $sub->whereIn('finding_id', $ids);
                    if ($a->scope_type === 'handling_inspectorate') {
                        $sub->orWhere('handling_unit_id', $a->scope_unit_id);
                    }
                })->orWhere(function ($sub) use ($authAssignments) {
                    $sub->whereIn('module', ['auth', 'access'])->whereIn('assignment_id', $authAssignments);
                });
            });
        }
        $v = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from', 'action' => 'nullable|string|max:100', 'module' => 'nullable|string|max:100', 'result' => 'nullable|in:succeeded,failed,denied', 'actor' => 'nullable|integer', 'request_id' => 'nullable|uuid', 'search' => 'nullable|string|max:100']);
        if (! empty($v['from'])) {
            $q->where('occurred_at', '>=', DateTime::cutoff($v['from'])->startOfDay());
        }
        if (! empty($v['to'])) {
            $q->where('occurred_at', '<', DateTime::cutoff($v['to'])->addDay()->startOfDay());
        }
        foreach (['action', 'module', 'result', 'request_id'] as $k) {
            if (! empty($v[$k])) {
                $q->where($k, $v[$k]);
            }
        }
        if (! empty($v['actor'])) {
            $q->where('actor_user_id', $v['actor']);
        }
        if (! empty($v['search'])) {
            $q->where('action', 'ilike', '%'.$v['search'].'%');
        }

        return $q;
    }

    public function audit(Request $request): Response
    {
        $this->access->authorize($request->user(), 'audit_logs.view');

        return Inertia::render('Admin/Index', DateTime::payload(['resource' => 'audit_logs', 'title' => 'Audit aktivitas', 'baseUrl' => '/operasional/audit', 'fields' => [], 'options' => [], 'records' => $this->auditQuery($request)->orderByDesc('id')->paginate(30)->withQueryString(), 'permissions' => ['create' => false, 'update' => false, 'archive' => false, 'export' => $this->access->permissionAllowed($request->user(), 'audit_logs.export')], 'filters' => $request->only(['search', 'from', 'to', 'action', 'module', 'result', 'actor', 'request_id'])]));
    }

    public function exportAudit(Request $request): StreamedResponse
    {
        $this->access->authorize($request->user(), 'audit_logs.export');
        $this->access->authorize($request->user(), 'audit_logs.view');
        $query = $this->auditQuery($request);
        $this->audit->record('audit_logs.exported', 'audit_logs', null, ['filters' => $request->only(['from', 'to', 'action', 'module', 'result', 'actor', 'request_id'])]);

        return response()->streamDownload(function () use ($query) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                throw new \RuntimeException('Cannot open export stream.');
            }
            fputcsv($out, ['Waktu (WIB)', 'Pelaksana', 'Modul', 'Aksi', 'Hasil', 'Objek', 'ID objek', 'Request ID']);
            foreach ($query->orderBy('id')->cursor() as $row) {
                $cells = [DateTime::display($row->occurred_at), $row->actor_user_id, $row->module, $row->action, $row->result, $row->resource_type, $row->resource_id, $row->request_id];
                fputcsv($out, array_map(fn ($s) => preg_match('/^[\s]*[=+@\-]/u', (string) $s) ? "'".$s : $s, $cells));
            }fclose($out);
        }, 'sip-tuntas-audit-'.now()->format('Ymd-His').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    /**
     * @return array<array-key, mixed>
     */
    private function logRows(Request $request): array
    {
        $v = $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d|after_or_equal:from', 'level' => 'nullable|in:DEBUG,INFO,NOTICE,WARNING,ERROR,CRITICAL,ALERT,EMERGENCY', 'search' => 'nullable|string|max:200', 'request_id' => 'nullable|uuid']);
        $path = storage_path('logs/operations-'.now()->format('Y-m-d').'.log');
        if (! is_file($path)) {
            $path = storage_path('logs/operations.log');
        }
        if (! is_file($path)) {
            return [];
        }
        $file = new \SplFileObject($path, 'r');
        $rows = [];
        $sequence = 0;
        if (filesize($path) > 1048576) {
            $file->fseek(-1048576, SEEK_END);
            $file->fgets();
        }
        while (! $file->eof()) {
            $line = $file->fgets();
            if (strlen($line) > 100000) {
                continue;
            }
            $r = json_decode($line, true);
            if (! is_array($r)) {
                continue;
            }
            try {
                $time = DateTime::instant($r['datetime'] ?? '')->setTimezone(DateTime::ZONE)->toDateString();
            } catch (\Throwable) {
                continue;
            }
            if (! empty($v['from']) && $time < $v['from']) {
                continue;
            }
            if (! empty($v['to']) && $time > $v['to']) {
                continue;
            }
            if (! empty($v['level']) && ($r['level_name'] ?? null) !== $v['level']) {
                continue;
            }
            if (! empty($v['request_id']) && ($r['context']['request_id'] ?? null) !== $v['request_id']) {
                continue;
            }
            $message = preg_replace('/(password|secret|token|authorization|otp)\s*[:=]\s*\S+/i', '$1=[REDACTED]', (string) ($r['message'] ?? ''));
            if (! empty($v['search']) && stripos($message, $v['search']) === false) {
                continue;
            }
            $rows[] = ['id' => ++$sequence, 'time' => $r['datetime'] ?? null, 'level' => $r['level_name'] ?? null, 'message' => mb_substr($message, 0, 1000), 'request_id' => $r['context']['request_id'] ?? null];
            if (count($rows) > 200) {
                array_shift($rows);
            }
        }

        return array_reverse($rows);
    }

    public function systemLogs(Request $request): Response
    {
        $this->access->authorize($request->user(), 'system_logs.view');
        $rows = $this->logRows($request);
        $page = max(1, (int) $request->input('page', 1));
        $pagination = new LengthAwarePaginator(array_slice($rows, ($page - 1) * 25, 25), count($rows), 25, $page, ['path' => $request->url(), 'query' => $request->query()]);

        return Inertia::render('Admin/Index', DateTime::payload(['resource' => 'system_logs', 'title' => 'Log Operasional', 'baseUrl' => '/operasional/log', 'fields' => [], 'options' => [], 'records' => $pagination, 'permissions' => ['create' => false, 'update' => false, 'archive' => false, 'export' => $this->access->permissionAllowed($request->user(), 'system_logs.export')], 'filters' => $request->only(['search', 'from', 'to', 'level', 'request_id'])]));
    }

    public function exportSystemLogs(Request $request): StreamedResponse
    {
        $this->access->authorize($request->user(), 'system_logs.view');
        $this->access->authorize($request->user(), 'system_logs.export');
        $rows = $this->logRows($request);
        $this->audit->record('system_logs.exported', 'system_logs', null, ['count' => count($rows)]);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                throw new \RuntimeException('Cannot open export stream.');
            }
            fputcsv($out, ['Waktu', 'Severity', 'Pesan tersanitasi', 'Request ID'], ',', '"', '');
            foreach ($rows as $row) {
                fputcsv($out, array_map(BuildReportExport::csvCell(...), [$row['time'], $row['level'], $row['message'], $row['request_id']]), ',', '"', '');
            }
            fclose($out);
        }, 'sip-tuntas-log-operasional.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'no-store']);
    }

    /**
     * @return array<string, string>
     */
    private function groups(): array
    {
        return ['site' => 'settings.site.manage', 'sla' => 'settings.site.manage', 'theme' => 'settings.theme.manage', 'smtp' => 'settings.smtp.manage', 'security' => 'security_policy.manage', 'retention' => 'log_retention.manage', 'monitoring' => 'monitoring.manage'];
    }

    public function settings(Request $request): Response
    {
        $allowed = [];
        foreach ($this->groups() as $prefix => $permission) {
            if ($this->access->permissionAllowed($request->user(), $permission)) {
                $allowed[] = $prefix;
            }
        }
        abort_if(! $allowed, 403);
        $values = array_filter($this->settings->snapshot(), fn ($key) => ! str_starts_with($key, 'theme.') && in_array(explode('.', $key)[0], $allowed, true), ARRAY_FILTER_USE_KEY);
        $values += ['site.name' => 'SIP-TUNTAS', 'site.description' => 'Sistem Informasi Pemantauan Tindak Lanjut Hasil Pengawasan Terintegrasi dan Tuntas', 'smtp.port' => 587, 'smtp.encryption' => 'tls', 'security.totp_required' => false, 'retention.audit_days' => 365, 'retention.system_days' => 30, 'monitoring.error_threshold' => 10, 'sla.reminder_enabled' => false];
        if (in_array('security', $allowed, true)) {
            $values += [
                'security.login_max_attempts' => 5,
                'security.login_window_minutes' => 1,
                'security.session_idle_minutes' => (int) config('session.lifetime'),
            ];
        }
        unset($values['sla.recommendation_age']);
        if (in_array('sla', $allowed, true)) {
            $values += $this->settings->get('sla.recommendation_age', []) + RecommendationAgeSla::DEFAULTS;
        }
        $palette = app(GlobalPalette::class);
        $paletteFields = [];
        if (in_array('theme', $allowed, true)) {
            foreach ($palette->values() as $token => $color) {
                $key = $palette->key($token);
                $values[$key] = $color;
                $paletteFields[] = ['key' => $key, 'token' => $token, 'label' => ucwords(str_replace('-', ' ', substr($token, 10))), 'type' => 'color'];
            }
        }
        $values = array_filter($values, fn ($key) => in_array(explode('.', $key)[0], $allowed, true), ARRAY_FILTER_USE_KEY);

        return Inertia::render('Settings/Platform', DateTime::payload(['settings' => $values, 'paletteFields' => $paletteFields, 'smtp_password_configured' => in_array('smtp', $allowed, true) && $this->settings->get('smtp.password') !== null, 'allowedGroups' => $allowed, 'canTestSmtp' => $this->access->permissionAllowed($request->user(), 'settings.smtp.test')]));
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $v = $request->validate(['settings' => 'required|array', 'reason' => 'nullable|string|max:2000']);
        $v['reason'] ??= 'Pembaruan konfigurasi aplikasi.';
        $rules = ['site.name' => 'required|string|max:100', 'site.description' => 'nullable|string|max:2000', 'smtp.host' => 'nullable|string|max:255', 'smtp.port' => 'required|integer|min:1|max:65535', 'smtp.username' => 'nullable|string|max:255', 'smtp.password' => 'nullable|string|max:2000', 'smtp.encryption' => 'nullable|in:tls,ssl,none', 'smtp.from_address' => 'nullable|email|max:255', 'smtp.from_name' => 'nullable|string|max:100', 'security.totp_required' => 'required|boolean', 'retention.audit_days' => 'required|integer|min:30|max:3650', 'retention.system_days' => 'required|integer|min:7|max:3650', 'monitoring.error_threshold' => 'required|integer|min:1|max:100000', 'sla.reminder_enabled' => 'required|boolean'];
        $rules += [
            'security.login_max_attempts' => 'required|integer|min:1|max:20',
            'security.login_window_minutes' => 'required|integer|min:1|max:60',
            'security.session_idle_minutes' => 'required|integer|min:5|max:480',
        ];
        $palette = app(GlobalPalette::class);
        foreach (array_keys($palette->definitions()) as $token) {
            $rules[$palette->key($token)] = 'required|string|regex:/^#[0-9a-fA-F]{6}$/D';
        }
        $sla = array_intersect_key($v['settings'], RecommendationAgeSla::DEFAULTS);
        if ($sla !== []) {
            $this->access->authorize($request->user(), 'settings.site.manage');
            $slaRules = [];
            foreach (RecommendationAgeSla::DEFAULTS as $key => $default) {
                $slaRules[str_replace('.', '_', $key)] = is_int($default)
                    ? 'required|integer|min:1|max:99999'
                    : 'required|string|max:30';
            }
            $input = [];
            foreach ($sla as $key => $value) {
                $input[str_replace('.', '_', $key)] = is_string($value) ? trim($value) : $value;
            }
            $validated = validator($input, $slaRules)->validate();
            if ($validated['sla_normal_days'] >= $validated['sla_urgent_days']
                || $validated['sla_urgent_days'] >= $validated['sla_critical_days']) {
                throw ValidationException::withMessages(['sla' => 'Batas akhir tiap kategori SLA harus lebih besar daripada kategori sebelumnya.']);
            }

            foreach (RecommendationAgeSla::DEFAULTS as $key => $default) {
                $value = $validated[str_replace('.', '_', $key)];
                $sla[$key] = is_int($default) ? (int) $value : $value;
            }
            $v['settings'] = array_diff_key($v['settings'], $sla);
        }
        foreach ($v['settings'] as $key => $value) {
            abort_unless(array_key_exists($key, $rules), 422, 'Pengaturan tidak dikenal.');
            $this->access->authorize($request->user(), $this->groups()[explode('.', $key)[0]]);
            validator(['settings' => [$key => $value]], ['settings.'.str_replace('.', '\\.', $key) => $rules[$key]])->validate();
        }
        if ($sla !== []) {
            $v['settings']['sla.recommendation_age'] = $sla;
        }
        DB::transaction(function () use ($v, $request) {
            $changed = [];
            foreach ($v['settings'] as $key => $value) {
                if ($key === 'smtp.password' && ($value === null || $value === '')) {
                    continue;
                }
                if (in_array($key, ['smtp.port', 'retention.audit_days', 'retention.system_days', 'monitoring.error_threshold', 'security.login_max_attempts', 'security.login_window_minutes', 'security.session_idle_minutes'], true)) {
                    $value = (int) $value;
                }
                if ($key === 'security.totp_required') {
                    $value = (bool) $value;
                }
                if ($key === 'sla.reminder_enabled') {
                    $value = (bool) $value;
                }
                $before = $this->settings->get($key);
                $this->settings->put($key, $value, $request->user()->id, $key === 'smtp.password');
                $changed[$key] = $key === 'smtp.password' ? ['changed' => true] : ['before' => $before, 'after' => $value];
                if ($key === 'security.totp_required' && $before !== $value) {
                    $latest = DB::table('security_policy_versions')->orderByDesc('version')->lockForUpdate()->first();
                    DB::table('security_policy_versions')->insert(['version' => ($latest->version ?? 0) + 1, 'totp_required' => $value, 'effective_at' => now(), 'changed_by' => $request->user()->id, 'reason' => $v['reason'], 'created_at' => now()]);
                }
            }
            $this->audit->record('settings.updated', 'site_settings', null, $changed, $v['reason']);
        });

        return back()->with('success', array_key_exists('security.totp_required', $v['settings']) ? 'Kebijakan keamanan disimpan. Kewajiban TOTP berlaku pada login berikutnya; batas login dan sesi berlaku pada request berikutnya.' : 'Pengaturan disimpan.');
    }

    public function testSmtp(Request $request): RedirectResponse
    {
        $this->access->authorize($request->user(), 'settings.smtp.test');
        $this->access->authorize($request->user(), 'settings.smtp.manage');
        $v = $request->validate(['recipient' => 'required|email|max:255']);
        $this->settings->applySmtp();
        try {
            Mail::raw('Ini adalah pengujian SMTP SIP-TUNTAS. Pesan ini tidak memuat data audit.', fn ($mail) => $mail->to($v['recipient'])->subject('Pengujian SMTP SIP-TUNTAS'));
            $this->audit->record('smtp.test_accepted', 'site_settings', null, ['recipient' => $v['recipient']]);

            return back()->with('success', 'Transport SMTP menerima pengiriman. Penerimaan di inbox belum dapat dipastikan.');
        } catch (\Throwable $e) {
            Log::channel('operations')->error('SMTP test failed', ['request_id' => $request->attributes->get('request_id'), 'exception_type' => get_class($e)]);
            $this->audit->record('smtp.test_failed', 'site_settings', null, [], null, 'failed');

            return back()->withErrors(['recipient' => 'Pengujian SMTP gagal. Periksa pengaturan dan log operasional.']);
        }
    }
}
