<?php

namespace App\Services;

use App\Models\Recommendation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class RecommendationPicSla
{
    public function evaluateMany(array $recommendations, ?CarbonImmutable $today = null): array
    {
        $ids = array_map(static fn ($row) => (int) $row->recommendation_id, $recommendations);
        if (! $ids) {
            return [];
        }
        $today ??= CarbonImmutable::now('Asia/Jakarta')->startOfDay();
        $recs = DB::table('recommendations as r')->join('findings as f', 'f.id', '=', 'r.finding_id')
            ->whereIn('r.id', $ids)->get(['r.id', 'r.created_at', 'r.finding_id', 'f.current_finalization_id'])->keyBy('id');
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
        $finals = DB::table('finalization_items as fi')->join('finalization_batches as fb', 'fb.id', '=', 'fi.finalization_batch_id')
            ->join('findings as f', 'f.id', '=', 'fb.finding_id')->whereColumn('f.current_finalization_id', 'fb.id')
            ->whereIn('fi.recommendation_id', $ids)->where('fi.final_status', 'SS')->where('fb.finalized_at', '<=', $today->endOfDay())
            ->orderBy('fb.finalized_at')->get(['fi.recommendation_id', 'fb.finalized_at'])->groupBy('recommendation_id');
        $grouped = $events->groupBy('recommendation_id');
        $results = [];
        foreach ($recs as $rec) {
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
            $results[$rec->id] = ['days' => count($days), 'paused' => ! $running && ! $finished, 'finished' => $finished,
                'running' => $running && ! $finished, 'days_remaining' => max(0, 60 - count($days))];
        }

        return $results;
    }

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
            ->where('fb.finalized_at', '<=', $today->endOfDay())->orderBy('fb.finalized_at')->get(['fb.finalized_at'])->last();
        $finished = $final !== null;
        if ($finished) {
            $finishDate = CarbonImmutable::parse($final->finalized_at)->setTimezone('Asia/Jakarta')->startOfDay();
            if ($running) {
                $this->includeDates($days, $start, $finishDate);
            }
            $running = false;
        }

        return ['days' => count($days), 'paused' => ! $running && ! $finished, 'finished' => $finished,
            'running' => $running, 'days_remaining' => max(0, 60 - count($days))];
    }

    private function includeDates(array &$days, CarbonImmutable $from, CarbonImmutable $through): void
    {
        for ($day = $from; $day->lessThanOrEqualTo($through); $day = $day->addDay()) {
            $days[$day->toDateString()] = true;
        }
    }
}
