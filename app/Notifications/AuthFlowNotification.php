<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Self-directed confirmations for the actions a user completes through the sign-in flow (accepting an
 * invite, or a follow/save they tapped before signing in). Stored on the acting user's own bell so
 * they persist instead of flashing by as a toast. Only ever fires during that onboarding flow.
 *
 * kind: 'now_friends' | 'now_following' (actorId = the other person) | 'now_saved' (specId).
 */
class AuthFlowNotification extends Notification
{
    public function __construct(
        public string $kind,
        public ?int $actorId = null,
        public ?int $specId = null,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return array_filter([
            'type' => $this->kind,
            'actor_id' => $this->actorId,
            'spec_id' => $this->specId,
        ], fn ($v) => $v !== null);
    }
}
