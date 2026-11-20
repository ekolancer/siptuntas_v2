<?php

namespace App\Console\Commands;

use App\Models\Recommendation;
use App\Models\User;
use App\Notifications\BusinessNotification;
use App\Services\AccessService;
use App\Services\BusinessNotificationService;
use App\Services\RecommendationAgeSla;
use App\Services\RecommendationPicSla;
use App\Services\SettingsService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SipTuntasSlaNotifications extends Command
{
    protected $signature = 'sip-tuntas:sla-notifications';

    protected $description = 'Notify responsible PICs about recommendation SLA thresholds';

    public function handle(RecommendationPicSla $sla, AccessService $access, SettingsService $settings, BusinessNotificationService $notifications): int
    {
        $thresholds = $settings->get('sla.recommendation_age', []) + RecommendationAgeSla::DEFAULTS;
        Recommendation::query()->whereNull('archived_at')->whereHas('finding', fn ($q) => $q->whereIn('workflow_stage', ['awaiting_evidence', 'pic_revision']))
            ->with('finding')->orderBy('id')->chunkById(100, function ($recommendations) use ($sla, $access, $thresholds, $notifications) {
                $managementOverdue = [];
                $picEvents = [];
                $results = $sla->evaluateMany($recommendations->map(fn ($recommendation) => (object) ['recommendation_id' => $recommendation->id])->all());
                foreach ($recommendations as $recommendation) {
                    $result = $results[$recommendation->id] ?? null;
                    if (! $result) {
                        continue;
                    }
                    if (! $result['running']) {
                        continue;
                    }
                    $category = RecommendationAgeSla::classify($result['days'], $thresholds);
                    $threshold = match ($category['key']) {
                        'urgent' => (int) $thresholds['sla.normal_days'] + 1,
                        'critical' => (int) $thresholds['sla.urgent_days'] + 1,
                        'overdue' => (int) $thresholds['sla.critical_days'] + 1,
                        default => 0,
                    };
                    $remaining = max(0, (int) $thresholds['sla.critical_days'] - $result['days']);
                    $kind = $result['days'] === (int) $thresholds['sla.critical_days'] - 2 ? 'remaining_3' : ($threshold ? 'entered_'.$category['key'] : null);
                    if ($kind === null || ($kind !== 'remaining_3' && $result['days'] !== $threshold)) {
                        if ($category['key'] === 'overdue' && $result['days'] === (int) $thresholds['sla.critical_days'] + 1) {
                            $managementOverdue[] = ['recommendation' => $recommendation, 'days' => $result['days']];
                        }

                        continue;
                    }
                    $picEvents[$kind.':'.$result['days']][] = ['recommendation' => $recommendation, 'category' => $category, 'remaining' => $remaining, 'days' => $result['days']];
                    if ($category['key'] === 'overdue' && $result['days'] === (int) $thresholds['sla.critical_days'] + 1) {
                        $managementOverdue[] = ['recommendation' => $recommendation, 'days' => $result['days']];
                    }
                }
                foreach ($picEvents as $bucket => $items) {
                    $eventKey = 'recommendations:sla:'.$bucket;
                    User::where('is_active', true)->chunkById(100, function ($users) use ($access, $items, $eventKey) {
                        $findingIds = array_values(array_unique(array_map(fn ($item) => (int) $item['recommendation']->finding_id, $items)));
                        $visibleByUser = $access->visibleFindingIdsForUsers($users, $findingIds, 'evidence.submit');
                        foreach ($users as $user) {
                            $visible = array_values(array_filter($items, fn ($item) => in_array((int) $item['recommendation']->finding_id, $visibleByUser[$user->id] ?? [], true)));
                            if (! $visible) {
                                continue;
                            }
                            $hash = md5($eventKey.':'.$user->id);
                            $id = substr($hash, 0, 8).'-'.substr($hash, 8, 4).'-'.substr($hash, 12, 4).'-'.substr($hash, 16, 4).'-'.substr($hash, 20);
                            $labels = collect($visible)->map(fn ($item) => 'S-'.str_pad((string) $item['recommendation']->id, 3, '0', STR_PAD_LEFT))->implode(', ');
                            $first = $visible[0];
                            DB::table('notifications')->insertOrIgnore([
                                'id' => $id, 'type' => BusinessNotification::class,
                                'notifiable_type' => $user->getMorphClass(), 'notifiable_id' => $user->id,
                                'data' => json_encode(['title' => 'Pengingat SLA: '.$first['category']['name'],
                                    'message' => count($visible) === 1 ? "{$labels} telah berjalan {$first['days']} hari. Sisa SLA {$first['remaining']} hari. Segera tindak lanjuti." : count($visible).' saran memasuki ambang SLA ('.$labels.'). Segera periksa dan tindak lanjuti.',
                                    'url' => route('findings.show', $first['recommendation']->finding, false), 'event_key' => $eventKey], JSON_THROW_ON_ERROR),
                                'read_at' => null, 'created_at' => now(), 'updated_at' => now(),
                            ]);
                        }
                    });
                }
                foreach ($managementOverdue as $item) {
                    $notifications->slaManagement($item['recommendation']->finding, $item['recommendation'], $item['days']);
                }
            });

        return self::SUCCESS;
    }
}
