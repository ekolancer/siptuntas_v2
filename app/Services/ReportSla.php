<?php

namespace App\Services;

use App\Models\AuditReport;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ReportSla
{
    public function days(AuditReport $report, ?CarbonImmutable $today = null): int
    {
        $today ??= CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $start = CarbonImmutable::parse($report->created_at)->setTimezone('Asia/Jakarta')->startOfDay();
        $days = [];
        $open = true;
        foreach (DB::table('report_lifecycle_events')->where('audit_report_id', $report->id)->orderBy('id')->get(['action', 'created_at']) as $event) {
            $date = CarbonImmutable::parse($event->created_at)->setTimezone('Asia/Jakarta')->startOfDay();
            if ($event->action === 'closed' && $open) {
                $this->includeDates($days, $start, $date);
                $open = false;
            } elseif ($event->action === 'reopened' && ! $open) {
                $start = $date;
                $open = true;
            }
        }
        if ($open) {
            $this->includeDates($days, $start, $today);
        }

        return count($days);
    }

    /** @param array<string, true> $days */
    private function includeDates(array &$days, CarbonImmutable $from, CarbonImmutable $through): void
    {
        for ($day = $from; $day->lessThanOrEqualTo($through); $day = $day->addDay()) {
            $days[$day->toDateString()] = true;
        }
    }
}
