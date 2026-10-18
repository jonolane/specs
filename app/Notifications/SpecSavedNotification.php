<?php

namespace App\Notifications;

use App\Models\Spec;
use App\Models\User;
use Illuminate\Notifications\Notification;

class SpecSavedNotification extends Notification
{
    public function __construct(public User $saver, public Spec $spec) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'spec_saved',
            'actor_id' => $this->saver->id,
            'spec_id' => $this->spec->id,
        ];
    }
}
