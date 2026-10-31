<?php

namespace App\Console\Commands;

use App\Services\SettingsService;
use Illuminate\Console\Command;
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
        $checks['storage'] = is_writable(storage_path('app/private')) ? 'ok' : 'failed';
        $threshold = 10;
        try {
            $threshold = max(1, (int) $settings->get('monitoring.error_threshold', 10));
        } catch (\Throwable) {
        }
        $errorCount = 0;
        $path = storage_path('logs/operations-'.now()->format('Y-m-d').'.log');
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
        foreach ($checks as $name => $status) {
            try {
                DB::table('monitoring_checks')->insert(['check_code' => $name, 'status' => $status, 'checked_at' => now(), 'expires_at' => now()->addMinutes(5), 'sanitized_details' => json_encode(['source' => 'scheduler'])]);
            } catch (\Throwable) {
            }
        }
        if (in_array('failed', $checks, true)) {
            Log::channel('operations')->error('Dependency health check failed', ['checks' => $checks]);
        }
        $this->line(json_encode(['checked_at' => now()->toIso8601String(), 'checks' => $checks], JSON_THROW_ON_ERROR));

        return in_array('failed', $checks, true) ? self::FAILURE : self::SUCCESS;
    }
}
