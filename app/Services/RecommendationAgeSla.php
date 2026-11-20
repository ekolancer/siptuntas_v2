<?php

namespace App\Services;

class RecommendationAgeSla
{
    public const DEFAULTS = [
        'sla.normal_name' => 'Normal',
        'sla.normal_days' => 30,
        'sla.urgent_name' => 'Segera',
        'sla.urgent_days' => 50,
        'sla.critical_name' => 'Kritis',
        'sla.critical_days' => 60,
    ];

    /**
     * @param  array<string, int|string>  $settings
     * @return list<array{key: string, name: int|string, range: string, end: int|null, value: int}>
     */
    public static function buckets(array $settings): array
    {
        $buckets = [];
        $remainingEnd = (int) $settings['sla.critical_days'];
        foreach (['normal', 'urgent', 'critical'] as $category) {
            $end = (int) $settings["sla.{$category}_days"];
            $remainingStart = max(0, (int) $settings['sla.critical_days'] - $end);
            $buckets[] = [
                'key' => $category,
                'name' => $settings["sla.{$category}_name"],
                'range' => "{$remainingEnd} – {$remainingStart} hari",
                'end' => $end,
                'value' => 0,
            ];
            $remainingEnd = max(0, $remainingStart - 1);
        }
        $buckets[] = ['key' => 'overdue', 'name' => 'Lewat SLA', 'range' => 'Terlambat 1+ hari', 'end' => null, 'value' => 0];

        return $buckets;
    }

    /**
     * @param  array<string, int|string>  $settings
     * @return array{key: string, name: int|string}
     */
    public static function classify(int $days, array $settings): array
    {
        foreach (['normal', 'urgent', 'critical'] as $category) {
            $end = (int) $settings["sla.{$category}_days"];
            if ($days <= $end) {
                return ['name' => $settings["sla.{$category}_name"], 'key' => $category];
            }
        }

        return ['name' => 'Lewat SLA', 'key' => 'overdue'];
    }
}
