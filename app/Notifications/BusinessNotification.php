<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class BusinessNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param array{title: string, message: string, url: string, event_key: string} $data */
    public function __construct(private array $data) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array{title: string, message: string, url: string, event_key: string} */
    public function toArray(object $notifiable): array
    {
        return $this->data;
    }
}
