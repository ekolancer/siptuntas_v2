<?php

namespace App\Console\Commands;

use App\Models\AuditReport;
use App\Models\User;
use App\Services\AccessService;
use App\Services\PermanentDeletionService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SipTuntasBulkDeleteReports extends Command
{
    protected $signature = 'sip-tuntas:reports-delete
        {--source= : APIP, BPK, or BPKP}
        {--year= : Audit year}
        {--unit= : Audited organizational unit ID}
        {--id=* : Explicit report ID, repeatable}
        {--actor= : Required explicit operator user ID}
        {--reason= : Required deletion reason}
        {--execute : Delete matching reports after confirmation}';

    protected $description = 'Preview or delete reports in an explicitly scoped development dataset';

    public function handle(PermanentDeletionService $deletion): int
    {
        $source = $this->option('source');
        $year = $this->option('year');
        $unit = $this->option('unit');
        $rawIds = $this->option('id');
        foreach (array_merge($rawIds, [$this->option('actor')]) as $value) {
            if (! is_string($value) || ! preg_match('/^[1-9][0-9]*$/D', $value) || filter_var($value, FILTER_VALIDATE_INT) === false) {
                $this->error('Pass --actor and --id values as positive integer IDs.');

                return self::FAILURE;
            }
        }
        $ids = array_values(array_unique(array_map('intval', $rawIds)));
        if (! $source && ! $year && ! $unit && ! $ids) {
            $this->error('Provide at least one explicit scope: --source, --year, --unit, or --id.');

            return self::FAILURE;
        }
        if ($source !== null && ! in_array($source, ['APIP', 'BPK', 'BPKP'], true)) {
            $this->error('Invalid --source.');

            return self::FAILURE;
        }
        if ($year !== null && (! preg_match('/^[0-9]{4}$/D', (string) $year) || (int) $year < 1900 || (int) $year > 2200)) {
            $this->error('Invalid --year.');

            return self::FAILURE;
        }
        if ($unit !== null && (! preg_match('/^[1-9][0-9]*$/D', (string) $unit) || filter_var($unit, FILTER_VALIDATE_INT) === false || ! DB::table('organizational_units')->where('id', (int) $unit)->exists())) {
            $this->error('Invalid --unit.');

            return self::FAILURE;
        }
        if ($ids && count($ids) !== count($this->option('id'))) {
            $this->error('Report IDs must be positive integers.');

            return self::FAILURE;
        }

        $actor = User::find((int) $this->option('actor'));
        $access = app(AccessService::class);
        if (! $actor || ! $access->permissionAllowed($actor, 'reports.delete')) {
            $this->error('Actor must be active with a valid reports.delete assignment.');

            return self::FAILURE;
        }
        $scope = ['source' => $source, 'year' => $year, 'unit' => $unit, 'ids' => $ids];
        $reports = $deletion->scopedReports($scope)->get();
        foreach ($reports as $report) {
            try {
                $deletion->assertReportUnitConsistency($report->id);
            } catch (\Illuminate\Validation\ValidationException $exception) {
                $this->error($exception->errors()['reason'][0] ?? 'Report unit assignment is inconsistent. Nothing deleted.');

                return self::FAILURE;
            }
            if (! $access->coversReport($actor, $report->id)) {
                $this->error('Actor does not cover every targeted report. Nothing deleted.');

                return self::FAILURE;
            }
        }
        $snapshot = $deletion->reportSnapshot(array_values($reports->map(fn (AuditReport $report): int => $report->id)->all()));
        if ($ids && $reports->count() !== count($ids)) {
            $this->error('One or more explicitly selected report IDs do not exist. Nothing deleted.');

            return self::FAILURE;
        }
        $findingCount = DB::table('findings')->whereIn('audit_report_id', $reports->modelKeys())->count();
        $recommendationCount = DB::table('recommendations')->whereIn('finding_id', DB::table('findings')->whereIn('audit_report_id', $reports->modelKeys())->select('id'))->count();
        $this->table(['ID', 'Source', 'Title', 'Year', 'Lifecycle'], $reports->map(fn ($report) => [$report->id, $report->source, $report->title, $report->audit_year, $report->lifecycle_status]));
        $findingIds = DB::table('findings')->whereIn('audit_report_id', $reports->modelKeys())->select('id');
        $submissionIds = DB::table('evidence_submissions')->whereIn('finding_id', $findingIds)->select('id');
        $attachmentCount = DB::table('submission_attachments')->whereIn('submission_id', $submissionIds)->count();
        $statementCount = DB::table('completion_statements')->whereIn('audit_report_id', $reports->modelKeys())->count();
        $this->line("Scope: {$reports->count()} reports, {$findingCount} findings, {$recommendationCount} recommendations, {$attachmentCount} attachments, {$statementCount} completion statements.");
        if ($reports->contains('lifecycle_status', 'closed')) {
            $this->error('Closed reports must be reopened before deletion. Nothing deleted.');

            return self::FAILURE;
        }
        if (! $this->option('execute')) {
            $this->info('Dry run. No data changed. Add --execute to continue.');

            return self::SUCCESS;
        }
        if (! app()->environment(['local', 'testing'])) {
            $this->error('Bulk deletion is restricted to local/testing environments.');

            return self::FAILURE;
        }
        $reason = trim((string) $this->option('reason'));
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 2000) {
            $this->error('Pass --reason with 5 to 2000 characters.');

            return self::FAILURE;
        }
        if ($reports->isEmpty()) {
            $this->info('No matching reports. No data changed.');

            return self::SUCCESS;
        }
        if ($this->ask('Type HAPUS to permanently delete every report listed above') !== 'HAPUS') {
            $this->warn('Cancelled. No data changed.');

            return self::FAILURE;
        }
        $resolver = request()->getUserResolver();
        request()->setUserResolver(fn () => $actor);
        try {
            $deletion->reports($actor, $scope, $reports->pluck('lock_version', 'id')->all(), $snapshot, $reason);
        } catch (\Throwable $error) {
            $this->error('Batch rolled back. No reports deleted.');
            if ($error instanceof ValidationException) {
                foreach ($error->errors() as $messages) {
                    $this->error(implode(' ', $messages));
                }
            } else {
                report($error);
            }

            return self::FAILURE;
        } finally {
            request()->setUserResolver($resolver);
        }
        $this->info("Deleted {$reports->count()} reports. Audit logs retained.");

        return self::SUCCESS;
    }
}
