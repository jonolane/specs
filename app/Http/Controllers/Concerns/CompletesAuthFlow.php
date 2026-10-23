<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Spec;
use App\Models\User;
use App\Notifications\AuthFlowNotification;
use App\Notifications\InviteJoinedNotification;
use App\Notifications\NewFollowerNotification;
use App\Notifications\SpecSavedNotification;

/**
 * Shared "what happens right after a user authenticates" logic, called from every auth path
 * (login, register, OAuth — including the guest-conversion branches, which don't fire the Login
 * event). Consumes a pending invite acceptance and/or a gated-action intent stored in the session.
 */
trait CompletesAuthFlow
{
    /**
     * @return string|null An explicit redirect target (invite profile / intent return), or null
     *                     when neither applied (caller falls back to its own default / intended()).
     */
    protected function postAuthTarget(): ?string
    {
        $user = auth()->user();
        $target = null;

        // 1) Invite acceptance → mutual follow (Friends) + notify both sides. The new user lands on
        //    the home feed (not the inviter's profile); the "now friends" bell note carries the context.
        if ($inviterId = session()->pull('invited_by')) {
            $inviter = User::find($inviterId);
            if ($inviter && $inviter->id !== $user->id) {
                $user->following()->syncWithoutDetaching([$inviter->id]);
                $inviter->following()->syncWithoutDetaching([$user->id]);
                $inviter->notify(new InviteJoinedNotification($user));
                $user->notify(new AuthFlowNotification('now_friends', actorId: $inviter->id));
            }
        }

        // 2) A gated action the guest tried before signing in (follow / save), then return there.
        if ($intent = session()->pull('auth_intent')) {
            $this->performAuthIntent($user, $intent);
            $return = $intent['return'] ?? null;
            if (is_string($return) && str_starts_with($return, '/')) {
                $target = $return;
            }
        }

        return $target;
    }

    private function performAuthIntent(User $user, array $intent): void
    {
        $id = (int) ($intent['id'] ?? 0);
        if (! $id) {
            return;
        }

        if (($intent['action'] ?? null) === 'follow') {
            $target = User::find($id);
            if ($target && $target->id !== $user->id) {
                $user->following()->syncWithoutDetaching([$target->id]);
                $target->notify(new NewFollowerNotification($user));
                $user->notify(new AuthFlowNotification('now_following', actorId: $target->id));
            }
        } elseif (($intent['action'] ?? null) === 'save') {
            $spec = Spec::find($id);
            if ($spec && ($spec->is_public || $spec->user_id === $user->id)) {
                $user->savedSpecs()->syncWithoutDetaching([$spec->id]);
                $spec->saves_count = $spec->savers()->count();
                $spec->save();
                if ($spec->user_id !== $user->id) {
                    $spec->user->notify(new SpecSavedNotification($user, $spec));
                }
                $user->notify(new AuthFlowNotification('now_saved', specId: $spec->id));
            }
        }
    }
}
