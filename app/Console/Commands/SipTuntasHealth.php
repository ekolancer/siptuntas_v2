<?php

namespace App\Console\Commands;

use App\Jobs\QueueHealthProbe;
use App\Services\SettingsService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SipTuntasHealth extends Command
{
    protected $signature = 'sip-tuntas:health';

    protected $description = 'Check dependencies and persist scheduler heartbeat without exposing credentials';

    public function handle(SettingsService $settings): int
    {
        $checks = [];
        try {
            DB::select('SELECT 1');
            $checks['database'] = 'ok';
        } catch (\Throwable) {
            $checks['database'] = 'failed';
        }
        try {
            Cache::put('sip-tuntas.heartbeat.scheduler', now()->toIso8601String(), now()->addMinutes(10));
            $checks['cache'] = 'ok';
        } catch (\Throwable) {
            $checks['cache'] = 'failed';
        }
        $checks['queue_dispatch'] = 'failed';
        if (! in_array(config('queue.connections.'.config('queue.default').'.driver'), ['sync', 'null', 'deferred', 'background'], true)) {
            try {
                dispatch(new QueueHealthProbe(now()->getTimestamp()));
                $checks['queue_dispatch'] = 'ok';
                $lastProbe = Cache::get('sip-tuntas.heartbeat.queue_probe');
                $checks['queue_probe'] = is_string($lastProbe) && Carbon::parse($lastProbe)->gt(now()->subMinutes(5)) && Carbon::parse($lastProbe)->lte(now()) ? 'ok' : 'failed';
            } catch (\Throwable) {
                $checks['queue_dispatch'] = 'failed';
            }
        }
        $checks['storage'] = is_writable(storage_path('app/private')) ? 'ok' : 'failed';
        $threshold = 10;
        try {
            $threshold = max(1, (int) $settings->get('monitoring.error_threshold', 10));
        } catch (\Throwable) {
        }
        $errorCount = 0;
        $path = storage_path('logs/operations-'.now()->format('Y-m-d').'.log');
        try {
            if (is_file($path)) {
                $log = new \SplFileObject($path, 'r');
                if (filesize($path) > 1048576) {
                    $log->fseek(-1048576, SEEK_END);
                    $log->fgets();
                }
                while (! $log->eof()) {
                    $row = json_decode($log->fgets(), true);
                    if (is_array($row) && (int) ($row['level'] ?? 0) >= 400) {
                        $errorCount++;
                    }
                }
            }
            $checks['application_errors'] = $errorCount >= $threshold ? 'failed' : 'ok';
        } catch (\Throwable) {
            $checks['application_errors'] = 'failed';
        }
        foreach ($checks as $name => $status) {
            try {
                DB::table('monitoring_checks')->insert(['check_code' => $name, 'status' => $status, 'checked_at' => now(), 'expires_at' => now()->addMinutes(5), 'sanitized_details' => json_encode(['source' => 'scheduler'])]);
            } catch (\Throwable) {
                $checks['monitoring_persistence'] = 'failed';
                break;
            }
        }
        if (in_array('failed', $checks, true)) {
            // Dependency failures must not inflate the application-error threshold on every health run.
            Log::channel('operations')->warning('Dependency health check failed', ['checks' => $checks]);
        }
        $this->line(json_encode(['checked_at' => now()->toIso8601String(), 'checks' => $checks], JSON_THROW_ON_ERROR));

        return in_array('failed', $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
