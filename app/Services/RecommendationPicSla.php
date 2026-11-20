<?php

namespace App\Services;

use App\Models\Recommendation;
use Carbon\CarbonImmutable;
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
        $today ??= CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $recs = DB::table('recommendations as r')->join('findings as f', 'f.id', '=', 'r.finding_id')
            ->whereIn('r.id', $ids)->get(['r.id', 'r.created_at', 'r.finding_id', 'f.current_finalization_id', 'f.business_status'])->keyBy('id');
        $events = DB::table('submission_items as si')->join('evidence_submissions as es', 'es.id', '=', 'si.submission_id')
            ->whereIn('si.recommendation_id', $ids)->where('es.status', 'submitted')
            ->get(['si.recommendation_id as recommendation_id', 'es.submitted_at as at', DB::raw("'submitted' as action")]);
        $returnRows = DB::table('finding_returns')->whereIn('finding_id', $recs->pluck('finding_id')->unique())
            ->where('destination', 'pic')->get(['finding_id', 'recommendation_ids', 'created_at as at']);
        foreach ($returnRows as $return) {
            foreach (array_map('intval', json_decode($return->recommendation_ids, true) ?: []) as $id) {
                if (in_array($id, $ids, true)) {
                    $events->push((object) ['recommendation_id' => $id, 'at' => $return->at, 'action' => 'returned']);
                }
            }
        }
        $snapshots = DB::table('finalization_items as fi')->join('finalization_batches as fb', 'fb.id', '=', 'fi.finalization_batch_id')
            ->join('findings as f', 'f.id', '=', 'fb.finding_id')->whereColumn('f.current_finalization_id', 'fb.id')
            ->whereIn('fi.recommendation_id', $ids)->where('fi.final_status', 'SS')->where('fb.finalized_at', '<=', $today->endOfDay())
            ->orderBy('fb.finalized_at')->get(['fi.recommendation_id', 'fi.sla_pic_days', 'fi.sla_thresholds']);
        $finals = DB::table('finalization_items as fi')->join('finalization_batches as fb', 'fb.id', '=', 'fi.finalization_batch_id')
            ->join('findings as f', 'f.id', '=', 'fb.finding_id')->whereColumn('f.current_finalization_id', 'fb.id')
            ->whereIn('fi.recommendation_id', $ids)->where('fi.final_status', 'SS')->where('fb.finalized_at', '<=', $today->endOfDay())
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
                    'thresholds' => $currentSettings, 'historical' => true, 'cutoff_date' => $imported->cutoff_date,
                ];

                continue;
            }
            $start = CarbonImmutable::parse($rec->created_at)->setTimezone('Asia/Jakarta')->startOfDay();
            $days = [];
            $running = true;
            foreach (($grouped->get($rec->id) ?? collect())->sortBy(fn ($event) => CarbonImmutable::parse($event->at)->getTimestamp().':'.($event->action === 'submitted' ? '0' : '1')) as $event) {
                $date = CarbonImmutable::parse($event->at)->setTimezone('Asia/Jakarta')->startOfDay();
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
                $finishedAt = CarbonImmutable::parse($final->finalized_at)->setTimezone('Asia/Jakarta')->startOfDay();
                $events = ($grouped->get($rec->id) ?? collect())->filter(fn ($event) => CarbonImmutable::parse($event->at)->setTimezone('Asia/Jakarta')->startOfDay()->lessThanOrEqualTo($finishedAt));
                $start = CarbonImmutable::parse($rec->created_at)->setTimezone('Asia/Jakarta')->startOfDay();
                $days = [];
                $running = true;
                $cutoff = $finishedAt;
                foreach ($events->sortBy(fn ($event) => CarbonImmutable::parse($event->at)->getTimestamp().':'.($event->action === 'submitted' ? '0' : '1')) as $event) {
                    $date = CarbonImmutable::parse($event->at)->setTimezone('Asia/Jakarta')->startOfDay();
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
            $results[$rec->id] = ['days' => $dayCount, 'paused' => ! $running && ! $finished, 'finished' => $finished,
                'running' => $running, 'days_remaining' => max(0, (int) (json_decode($snapshot->sla_thresholds ?? 'null', true)['sla.critical_days'] ?? RecommendationAgeSla::DEFAULTS['sla.critical_days']) - $dayCount),
                'finished_at' => $final?->finalized_at,
                'thresholds' => $snapshot ? json_decode($snapshot->sla_thresholds, true) : $currentSettings];
        }

        return $results;
    }

    /**
     * @param  array<string, int|string>  $settings
     * @return array<string, mixed>
     */
    public function snapshot(Recommendation $recommendation, array $settings, ?CarbonImmutable $at = null): array
    {
        $result = $this->evaluate($recommendation, $at?->startOfDay());
        $result['thresholds'] = $settings;
        $result['category'] = RecommendationAgeSla::classify($result['days'], $settings);

        return $result;
    }

    /** @return array<string, mixed> */
    public function evaluate(Recommendation|int $recommendation, ?CarbonImmutable $today = null): array
    {
        $recommendation = $recommendation instanceof Recommendation
            ? $recommendation->loadMissing('finding')
            : Recommendation::with('finding')->findOrFail($recommendation);
        $today ??= CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $start = CarbonImmutable::parse($recommendation->created_at)->setTimezone('Asia/Jakarta')->startOfDay();
        $events = DB::table('submission_items as si')->join('evidence_submissions as es', 'es.id', '=', 'si.submission_id')
            ->where('si.recommendation_id', $recommendation->id)->where('es.status', 'submitted')
            ->get(['es.id', 'es.submitted_at as at', DB::raw("'submitted' as action")]);
        $returns = DB::table('finding_returns')->where('finding_id', $recommendation->finding_id)
            ->where('destination', 'pic')->orderBy('created_at')->get(['recommendation_ids', 'created_at as at']);
        foreach ($returns as $return) {
            if (in_array($recommendation->id, array_map('intval', json_decode($return->recommendation_ids, true) ?: []), true)) {
                $events->push((object) ['id' => 0, 'at' => $return->at, 'action' => 'returned']);
            }
        }
        $events = $events->sortBy(fn ($event) => CarbonImmutable::parse($event->at)->getTimestamp().':'.($event->action === 'submitted' ? '0' : '1'))->values();
        $days = [];
        $running = true;
        foreach ($events as $event) {
            $date = CarbonImmutable::parse($event->at)->setTimezone('Asia/Jakarta')->startOfDay();
            if ($event->action === 'submitted' && $running) {
                $this->includeDates($days, $start, $date);
                $running = false;
            } elseif ($event->action === 'returned' && ! $running) {
                $start = $date;
                $running = true;
            }
        }
        if ($running) {
            $this->includeDates($days, $start, $today);
        }

        $final = DB::table('finalization_items as fi')->join('finalization_batches as fb', 'fb.id', '=', 'fi.finalization_batch_id')
            ->join('findings as f', 'f.id', '=', 'fb.finding_id')->whereColumn('f.current_finalization_id', 'fb.id')
            ->where('fi.recommendation_id', $recommendation->id)->where('fi.final_status', 'SS')
            ->where('fb.finalized_at', '<=', $today->endOfDay())->orderByDesc('fb.finalized_at')->first(['fb.finalized_at']);
        $finished = $final !== null;
        if ($finished) {
            $finishDate = CarbonImmutable::parse($final->finalized_at)->setTimezone('Asia/Jakarta')->startOfDay();
            if ($running) {
                $this->includeDates($days, $start, $finishDate);
            }
            $running = false;
        }

        return ['days' => count($days), 'paused' => ! $running && ! $finished, 'finished' => $finished,
            'running' => $running, 'days_remaining' => max(0, (int) RecommendationAgeSla::DEFAULTS['sla.critical_days'] - count($days)),
            'finished_at' => $final?->finalized_at, 'thresholds' => app(SettingsService::class)->get('sla.recommendation_age', []) + RecommendationAgeSla::DEFAULTS];
    }

    /** @param array<string, true> $days */
    private function includeDates(array &$days, CarbonImmutable $from, CarbonImmutable $through): void
    {
        for ($day = $from; $day->lessThanOrEqualTo($through); $day = $day->addDay()) {
            $days[$day->toDateString()] = true;
        }
    }
}
