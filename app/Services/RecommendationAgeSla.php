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

    public static function buckets(array $settings): array
    {
        $buckets = [];
        $start = 1;
        foreach (['normal', 'urgent', 'critical'] as $category) {
            $end = (int) $settings["sla.{$category}_days"];
            $buckets[] = [
                'name' => $settings["sla.{$category}_name"],
                'range' => $start === $end ? "{$end} hari" : "{$start}–{$end} hari",
                'end' => $end,
                'value' => 0,
            ];
            $start = $end + 1;
        }
        $buckets[] = ['name' => 'Lewat SLA', 'range' => "{$start}+ hari", 'end' => null, 'value' => 0];

        return $buckets;
    }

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
