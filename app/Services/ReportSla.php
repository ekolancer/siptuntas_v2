<?php

namespace App\Services;

use App\Models\AuditReport;
use App\Support\DateTime;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class ReportSla
{
    public function days(AuditReport $report, ?CarbonImmutable $today = null): int
    {
        if (! $report->created_at) {
            return 0;
        }
        $today = DateTime::day($today);
        $start = DateTime::day(DateTime::instant($report->created_at));
        $days = [];
        $open = true;
        foreach (DB::table('report_lifecycle_events')->where('audit_report_id', $report->id)->where('created_at', '<', $today->addDay())->orderBy('id')->get(['action', 'created_at']) as $event) {
            $date = DateTime::day(DateTime::instant($event->created_at));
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
