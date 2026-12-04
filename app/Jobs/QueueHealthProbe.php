<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

class QueueHealthProbe implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 300;

    public int $tries = 1;

    public int $timeout = 15;

    public function __construct(public int $dispatchedAt) {}

    public function handle(): void
    {
        // A delayed probe must not make a stalled queue look healthy.
        if ($this->dispatchedAt > now()->timestamp || $this->dispatchedAt <= now()->subMinutes(5)->timestamp) {
            return;
        }
        Cache::put('sip-tuntas.heartbeat.queue_probe', now()->toIso8601String(), now()->addMinutes(10));
    }
}
