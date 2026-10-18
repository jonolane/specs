<?php

namespace App\Notifications;

use App\Models\Spec;
use App\Models\User;
use Illuminate\Notifications\Notification;

class SpecSentNotification extends Notification
{
    public function __construct(public User $sender, public Spec $spec, public ?string $note = null) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    // Store IDs only — the bell re-resolves them so it always renders fresh data.
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'spec_sent',
            'sender_id' => $this->sender->id,
            'spec_id' => $this->spec->id,
            'note' => $this->note,
        ];
    }
}
