<?php

namespace App\Notifications;

use App\Models\Spec;
use App\Models\User;
use Illuminate\Notifications\Notification;

class SpecPostedNotification extends Notification
{
    public function __construct(public User $author, public Spec $spec) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'friend_posted',
            'actor_id' => $this->author->id,
            'spec_id' => $this->spec->id,
        ];
    }
}
