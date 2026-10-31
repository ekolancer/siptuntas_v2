<?php

namespace App\Console\Commands;

use App\Services\AuditService;
use App\Services\SettingsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SipTuntasRetention extends Command
{
    protected $signature = 'sip-tuntas:retention {--execute : Archive and prune after operator configuration}';

    protected $description = 'Archive old audit events and prune rotated system logs; dry run by default';

    public function handle(SettingsService $settings, AuditService $audit): int
    {
        $days = max(30, min(3650, (int) $settings->get('retention.audit_days', 365)));
        $systemDays = max(7, min(3650, (int) $settings->get('retention.system_days', 30)));
        $cutoff = now()->subDays($days);
        $count = DB::table('audit_logs')->where('occurred_at', '<', $cutoff)->count();
        $this->line('Audit events eligible: '.$count.'; retention '.$days.' days.');
        if (! $this->option('execute')) {
            $this->info('Dry run. No events or files changed.');

            return self::SUCCESS;
        }
        if (! config('sip-tuntas.retention_execution_enabled', false)) {
            $this->error('Set SIP_TUNTAS_RETENTION_ENABLED=true only for an authorized maintenance process.');

            return self::FAILURE;
        }
        $directory = storage_path('app/private/log-archives');
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new \RuntimeException('Cannot create archive directory.');
        }
        $archived = 0;
        while (true) {
            $rows = DB::table('audit_logs')->where('occurred_at', '<', $cutoff)->orderBy('id')->limit(5000)->get();
            if ($rows->isEmpty()) {
                break;
            }
            $name = 'audit-'.now()->format('YmdHis').'-'.Str::uuid().'.jsonl.gz';
            $path = $directory.'/'.$name;
            $stream = gzopen($path, 'wb9');
            if (! $stream) {
                throw new \RuntimeException('Cannot open archive.');
            }
            try {
                foreach ($rows as $row) {
                    if (gzwrite($stream, json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)."\n") === false) {
                        throw new \RuntimeException('Cannot write archive.');
                    }
                }
            } finally {
                gzclose($stream);
            }
            $ids = $rows->pluck('id')->all();
            $hash = hash_file('sha256', $path);
            DB::transaction(function () use ($ids, $name, $hash, $audit) {
                DB::table('audit_logs')->whereIn('id', $ids)->delete();
                $audit->record('audit_logs.archived', 'audit_logs', null, ['archive_name' => $name, 'sha256' => $hash, 'count' => count($ids)], 'Scheduled retention archive');
            });
            $archived += count($ids);
        }
        $removed = 0;
        foreach (glob(storage_path('logs/operations-*.log')) ?: [] as $file) {
            if (is_file($file) && filemtime($file) < now()->subDays($systemDays)->timestamp) {
                if (unlink($file)) {
                    $removed++;
                }
            }
        }
        $audit->record('retention.completed', 'audit_logs', null, ['archived_events' => $archived, 'removed_rotated_logs' => $removed]);
        $this->info('Archived '.$archived.' audit events; pruned '.$removed.' rotated logs.');

        return self::SUCCESS;
    }
}
