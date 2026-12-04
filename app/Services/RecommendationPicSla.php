<?php

namespace App\Services;

use App\Models\Recommendation;
use App\Support\DateTime;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

class RecommendationPicSla
{
    /**
     * @param  array<array-key, \stdClass>  $recommendations
     * @return array<int, array<string, mixed>>
     */
    public function evaluateMany(array $recommendations, ?CarbonImmutable $today = null): array
    {
        $ids = array_map(static fn ($row) => (int) $row->recommendation_id, $recommendations);
        if (! $ids) {
            return [];
        }
        $today = DateTime::day($today);
        $recs = DB::table('recommendations as r')->join('findings as f', 'f.id', '=', 'r.finding_id')
            ->whereIn('r.id', $ids)->get(['r.id', 'r.created_at', 'r.finding_id', 'r.current_finalization_id', 'r.business_status'])->keyBy('id');
        $events = DB::table('submission_items as si')->join('evidence_submissions as es', 'es.id', '=', 'si.submission_id')
            ->whereIn('si.recommendation_id', $ids)->where('es.status', 'submitted')->where('es.submitted_at', '<', $today->addDay())
            ->get(['si.recommendation_id as recommendation_id', 'es.submitted_at as at', DB::raw("'submitted' as action")]);
        $returnRows = DB::table('finding_returns')->whereIn('finding_id', $recs->pluck('finding_id')->unique())
            ->where('destination', 'pic')->where('created_at', '<', $today->addDay())->get(['finding_id', 'recommendation_ids', 'created_at as at']);
        foreach ($returnRows as $return) {
            foreach (array_map('intval', json_decode($return->recommendation_ids, true) ?: []) as $id) {
                if (in_array($id, $ids, true)) {
                    $events->push((object) ['recommendation_id' => $id, 'at' => $return->at, 'action' => 'returned']);
                }
            }
        }
        $snapshots = DB::table('finalization_items as fi')->join('finalization_batches as fb', 'fb.id', '=', 'fi.finalization_batch_id')
            ->join('recommendations as r', 'r.id', '=', 'fi.recommendation_id')->whereColumn('r.current_finalization_id', 'fb.id')->whereColumn('fi.recommendation_version', 'r.content_version')
            ->whereIn('fi.recommendation_id', $ids)->where('fi.final_status', 'SS')->where('fb.finalized_at', '<', $today->addDay())
            ->orderBy('fb.finalized_at')->get(['fi.recommendation_id', 'fi.sla_pic_days', 'fi.sla_thresholds']);
        $finals = DB::table('finalization_items as fi')->join('finalization_batches as fb', 'fb.id', '=', 'fi.finalization_batch_id')
            ->join('recommendations as r', 'r.id', '=', 'fi.recommendation_id')->whereColumn('r.current_finalization_id', 'fb.id')->whereColumn('fi.recommendation_version', 'r.content_version')
            ->whereIn('fi.recommendation_id', $ids)->where('fi.final_status', 'SS')->where('fb.finalized_at', '<', $today->addDay())
            ->orderBy('fb.finalized_at')->get(['fi.recommendation_id', 'fb.finalized_at'])->groupBy('recommendation_id');
        $grouped = $events->groupBy('recommendation_id');
        $results = [];
        $currentSettings = app(SettingsService::class)->get('sla.recommendation_age', []) + RecommendationAgeSla::DEFAULTS;
        $historical = DB::table('historical_import_recommendations')->whereIn('recommendation_id', $ids)->get()->keyBy('recommendation_id');
        foreach ($recs as $rec) {
            $imported = $historical->get($rec->id);
            if ($imported && ($rec->business_status !== 'SS' || ! $rec->current_finalization_id)) {
                $today = $today->setTimezone('Asia/Jakarta')->startOfDay();
                $cutoff = CarbonImmutable::parse($imported->cutoff_date, 'Asia/Jakarta')->startOfDay();
                $dayCount = $rec->business_status === 'SS' ? 0 : (int) max(1, $cutoff->diffInDays($today));
                $results[$rec->id] = [
                    'days' => $dayCount, 'paused' => false, 'finished' => $rec->business_status === 'SS',
                    'running' => $rec->business_status !== 'SS', 'days_remaining' => 0,
                    'finished_at' => $rec->business_status === 'SS' ? $imported->cutoff_date : null,
                    'days_overdue' => $rec->business_status === 'SS' ? 0 : $dayCount,
                    'category' => $rec->business_status === 'SS' ? ['key' => 'completed', 'name' => 'Sesuai data pada tanggal acuan'] : ['key' => 'overdue', 'name' => 'Lewat SLA'],
                    'thresholds' => $currentSettings, 'historical' => true, 'cutoff_date' => $imported->cutoff_date,
                ];

                continue;
            }
            $start = DateTime::day(DateTime::instant($rec->created_at));
            $days = [];
            $running = true;
            foreach (($grouped->get($rec->id) ?? collect())->sortBy(fn ($event) => DateTime::instant($event->at)->getTimestamp().':'.($event->action === 'submitted' ? '0' : '1')) as $event) {
                $date = DateTime::day(DateTime::instant($event->at));
                if ($event->action === 'submitted' && $running) {
                    $this->includeDates($days, $start, $date);
                    $running = false;
                } elseif ($event->action === 'returned' && ! $running) {
                    $start = $date;
                    $running = true;
                }
            }
            $final = $finals->get($rec->id)?->last();
            $finished = $final !== null;
            if ($finished) {
                $finishedAt = DateTime::day(DateTime::instant($final->finalized_at));
                $events = ($grouped->get($rec->id) ?? collect())->filter(fn ($event) => DateTime::day(DateTime::instant($event->at))->lessThanOrEqualTo($finishedAt));
                $start = DateTime::day(DateTime::instant($rec->created_at));
                $days = [];
                $running = true;
                $cutoff = $finishedAt;
                foreach ($events->sortBy(fn ($event) => DateTime::instant($event->at)->getTimestamp().':'.($event->action === 'submitted' ? '0' : '1')) as $event) {
                    $date = DateTime::day(DateTime::instant($event->at));
                    if ($event->action === 'submitted' && $running) {
                        $this->includeDates($days, $start, $date);
                        $running = false;
                    } elseif ($event->action === 'returned' && ! $running) {
                        $start = $date;
                        $running = true;
                    }
                }
            } else {
                $cutoff = $today;
            }
            if ($running) {
                $this->includeDates($days, $start, $cutoff);
            }
            $running = $running && ! $finished;
            $snapshot = $snapshots->where('recommendation_id', $rec->id)->last();
            $dayCount = $finished && $snapshot?->sla_pic_days !== null ? (int) $snapshot->sla_pic_days : count($days);
            $thresholds = $snapshot ? (json_decode($snapshot->sla_thresholds ?? 'null', true) ?? $currentSettings) : $currentSettings;
            $results[$rec->id] = ['days' => $dayCount, 'paused' => ! $running && ! $finished, 'finished' => $finished,
                'running' => $running, 'days_remaining' => $finished ? 0 : max(0, (int) $thresholds['sla.critical_days'] - $dayCount),
                'days_overdue' => max(0, $dayCount - (int) $thresholds['sla.critical_days']),
                'category' => RecommendationAgeSla::classify($dayCount, $thresholds),
                'finished_at' => $final ? DateTime::instant($final->finalized_at)->utc()->toISOString() : null,
                'thresholds' => $thresholds];
        }

        return $results;
    }

    /**
     * @param  array<string, int|string>  $settings
     * @return array<string, mixed>
     */
    public function snapshot(Recommendation $recommendation, array $settings, ?CarbonImmutable $at = null): array
    {
        $result = $this->evaluate($recommendation, $at);
        $result['thresholds'] = $settings;
        $result['category'] = ($result['historical'] ?? false) ? $result['category'] : RecommendationAgeSla::classify($result['days'], $settings);

        return $result;
    }

    /** @return array<string, mixed> */
    public function evaluate(Recommendation|int $recommendation, ?CarbonImmutable $today = null): array
    {
        $id = $recommendation instanceof Recommendation ? $recommendation->id : $recommendation;

        return $this->evaluateMany([(object) ['recommendation_id' => $id]], $today)[$id]
            ?? throw new ModelNotFoundException;
    }

    /** @param array<string, true> $days */
    private function includeDates(array &$days, CarbonImmutable $from, CarbonImmutable $through): void
    {
        for ($day = $from; $day->lessThanOrEqualTo($through); $day = $day->addDay()) {
            $days[$day->toDateString()] = true;
        }
    }
}
