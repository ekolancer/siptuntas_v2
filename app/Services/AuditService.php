<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AuditService
{
    /** @param array<string, mixed> $state */
    public function recordImpersonationSession(User $actor, User $target, array $state): void
    {
        $request = app()->bound('request') ? request() : null;
        $assignment = app(AccessService::class)->assignment($actor);
        DB::table('audit_logs')->insert([
            'occurred_at' => now(),
            'actor_user_id' => $actor->id,
            'actor_type' => 'user',
            'actor_snapshot' => json_encode(['id' => $actor->id, 'name' => $actor->name]),
            'assignment_id' => $assignment?->id,
            'authority_snapshot' => json_encode(['role_id' => $assignment?->role_id, 'scope_type' => $assignment?->scope_type, 'scope_unit_id' => $assignment?->scope_unit_id]),
            'module' => 'impersonation',
            'action' => 'impersonation.session',
            'result' => 'succeeded',
            'resource_type' => 'user',
            'resource_id' => $target->id,
            'request_id' => $request?->attributes->get('request_id') ?? (string) Str::uuid(),
            'route_name' => $request?->route()?->getName(),
            'http_method' => $request?->method(),
            'sanitized_changes' => json_encode([
                'message' => $actor->name.' melakukan impersonate sebagai '.$target->name.'.',
                'session_key' => $state['session_key'] ?? null,
                'started_at' => $state['started_at'] ?? now()->toIso8601String(),
                'expires_at' => $state['expires_at'] ?? null,
                'ended_at' => null,
            ]),
            'client_context' => json_encode(['ip' => $request?->ip(), 'user_agent' => mb_substr($request?->userAgent() ?? '', 0, 300)]),
        ]);
    }

    /** @param array<string, mixed> $state */
    public function recordImpersonationEnd(User $actor, User $target, array $state): void
    {
        $key = $state['session_key'] ?? null;
        if (! is_string($key)) {
            return;
        }
        $rows = DB::table('audit_logs')->where('action', 'impersonation.session')
            ->where('actor_user_id', $actor->id)->where('resource_id', $target->id)
            ->orderByDesc('id')->get(['id', 'sanitized_changes']);
        foreach ($rows as $row) {
            $changes = is_array($row->sanitized_changes)
                ? $row->sanitized_changes
                : json_decode((string) $row->sanitized_changes, true, 512, JSON_THROW_ON_ERROR);
            if (($changes['session_key'] ?? null) !== $key) {
                continue;
            }
            $changes['ended_at'] = now()->toIso8601String();
            DB::table('audit_logs')->where('id', $row->id)->update([
                'sanitized_changes' => json_encode($changes, JSON_THROW_ON_ERROR),
            ]);
            break;
        }
    }

    /**
     * @param  array<array-key, mixed>  $changes
     */
    public function record(string $action, string $resourceType, int|string|null $resourceId, array $changes = [], ?string $reason = null, string $result = 'succeeded'): void
    {
        $request = app()->bound('request') ? request() : null;
        $user = $request?->attributes->get('impersonation.actor') ?? $request?->user();
        $assignment = $user ? app(AccessService::class)->assignment($user) : null;
        $context = $request?->attributes->get('audit_context', []);
        $finding = in_array($resourceType, ['finding', 'findings'], true) && $resourceId ? DB::table('findings')->where('id', $resourceId)->first() : null;
        $reportId = $finding->audit_report_id ?? (in_array($resourceType, ['report', 'audit_report', 'audit_reports'], true) ? $resourceId : null);
        DB::table('audit_logs')->insert([
            'occurred_at' => now(), 'actor_user_id' => $user?->id,
            'actor_type' => $user ? 'user' : (app()->runningInConsole() ? 'system' : 'anonymous'),
            'actor_snapshot' => json_encode($user ? ['id' => $user->id, 'name' => $user->name] : []),
            'assignment_id' => $assignment?->id ?? ($context['assignment_id'] ?? null),
            'authority_snapshot' => json_encode($assignment ? ['role_id' => $assignment->role_id, 'scope_type' => $assignment->scope_type, 'scope_unit_id' => $assignment->scope_unit_id, 'action' => $action, 'permission_codes' => app(AccessService::class)->permissions($user)] : []),
            'module' => explode('.', $action)[0], 'action' => $action, 'result' => $result,
            'resource_type' => $resourceType, 'resource_id' => $resourceId,
            'finding_id' => $finding?->id, 'report_id' => $reportId, 'handling_unit_id' => $finding?->handling_unit_id,
            'request_id' => $request?->attributes->get('request_id') ?? (string) Str::uuid(),
            'route_name' => $request?->route()?->getName(), 'http_method' => $request?->method(),
            'response_status' => $context['response_status'] ?? null,
            'sanitized_changes' => json_encode($this->sanitize($changes), JSON_THROW_ON_ERROR),
            'reason' => $reason ? mb_substr($reason, 0, 2000) : null,
            'client_context' => json_encode(['ip' => $request?->ip(), 'user_agent' => mb_substr($request?->userAgent() ?? '', 0, 300)]),
        ]);
    }

    /**
     * @param  array<array-key, mixed>  $input
     * @return array<array-key, mixed>
     */
    public function sanitize(array $input): array
    {
        $safe = [];
        foreach ($input as $key => $value) {
            if (preg_match('/password|secret|token|recovery|cookie|authorization|otp|credential|binding|payload/i', (string) $key)) {
                $safe[$key] = '[REDACTED]';
            } elseif (is_array($value)) {
                $safe[$key] = $this->sanitize($value);
            } elseif (is_scalar($value) || $value === null) {
                $safe[$key] = is_string($value) && filter_var($value, FILTER_VALIDATE_URL)
                    ? preg_replace('/[?#].*$/', '', $value) : $value;
            }
        }

        return $safe;
    }
}
