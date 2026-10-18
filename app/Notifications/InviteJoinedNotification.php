<?php

namespace App\Notifications;

use App\Models\User;
use Illuminate\Notifications\Notification;

class InviteJoinedNotification extends Notification
{
    public function __construct(public User $newUser) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'invite_joined',
            'actor_id' => $this->newUser->id,
        ];
    }
}
