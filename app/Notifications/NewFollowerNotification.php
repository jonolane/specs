<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class NewFollowerNotification extends Notification
{
    public function __construct(public User $follower) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    // Store IDs only — the bell re-resolves them so it always renders fresh data.
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'follow',
            'actor_id' => $this->follower->id,
        ];
    }
}
