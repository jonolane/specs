<?php

namespace App\Http\Controllers;

use App\Models\Spec;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Notifications. Notifications store only IDs, so we batch-resolve the referenced users/specs
     * here and render fresh (handles renamed handles / edited specs cleanly). Returns the list
     * partial for the bell's AJAX fetch, or a full page for a normal visit (the phone menu link),
     * which also marks everything read.
     */
    public function index(Request $request): View
    {
        $notes = auth()->user()->notifications()->latest()->limit(20)->get();

        $userIds = [];
        $specIds = [];
        foreach ($notes as $n) {
            $d = $n->data;
            foreach (['actor_id', 'sender_id'] as $k) {
                if (! empty($d[$k])) $userIds[] = $d[$k];
            }
            if (! empty($d['spec_id'])) $specIds[] = $d['spec_id'];
        }
        $users = User::whereIn('id', array_unique($userIds))->get()->keyBy('id');
        $specs = Spec::with('user')->whereIn('id', array_unique($specIds))->get()->keyBy('id');

        $items = $notes->map(function ($n) use ($users, $specs) {
            $d = $n->data;
            $unread = is_null($n->read_at);

            if (($d['type'] ?? null) === 'follow') {
                $actor = $users->get($d['actor_id'] ?? null);
                if (! $actor) return null;
                return [
                    'type' => 'follow', 'actor' => $actor, 'spec' => null, 'note' => null,
                    'created_at' => $n->created_at, 'url' => route('users.show', $actor->username), 'unread' => $unread,
                ];
            }

            if (($d['type'] ?? null) === 'spec_sent') {
                $actor = $users->get($d['sender_id'] ?? null);
                $spec = $specs->get($d['spec_id'] ?? null);
                if (! $actor || ! $spec) return null;   // spec deleted → drop the stale item
                return [
                    'type' => 'spec_sent', 'actor' => $actor, 'spec' => $spec, 'note' => $d['note'] ?? null,
                    'created_at' => $n->created_at, 'url' => route('specs.show', $spec), 'unread' => $unread,
                ];
            }

            if (($d['type'] ?? null) === 'invite_joined') {
                $actor = $users->get($d['actor_id'] ?? null);
                if (! $actor) return null;
                return [
                    'type' => 'invite_joined', 'actor' => $actor, 'spec' => null, 'note' => null,
                    'created_at' => $n->created_at, 'url' => route('users.show', $actor->username), 'unread' => $unread,
                ];
            }

            if (in_array($d['type'] ?? null, ['spec_saved', 'friend_posted'], true)) {
                $actor = $users->get($d['actor_id'] ?? null);
                $spec = $specs->get($d['spec_id'] ?? null);
                if (! $actor || ! $spec) return null;   // spec deleted → drop the stale item
                return [
                    'type' => $d['type'], 'actor' => $actor, 'spec' => $spec, 'note' => null,
                    'created_at' => $n->created_at, 'url' => route('specs.show', $spec), 'unread' => $unread,
                ];
            }

            // Self-confirmations from the sign-in flow (accepted an invite, or a follow/save).
            if (in_array($d['type'] ?? null, ['now_friends', 'now_following'], true)) {
                $actor = $users->get($d['actor_id'] ?? null);
                if (! $actor) return null;
                return [
                    'type' => $d['type'], 'actor' => $actor, 'spec' => null, 'note' => null,
                    'created_at' => $n->created_at, 'url' => route('users.show', $actor->username), 'unread' => $unread,
                ];
            }

            if (($d['type'] ?? null) === 'now_saved') {
                $spec = $specs->get($d['spec_id'] ?? null);
                if (! $spec) return null;
                return [
                    'type' => 'now_saved', 'actor' => $spec->user, 'spec' => $spec, 'note' => null,
                    'created_at' => $n->created_at, 'url' => route('specs.show', $spec), 'unread' => $unread,
                ];
            }

            return null;
        })->filter()->values();

        if ($request->wantsJson() || $request->ajax()) {
            return view('notifications._list', compact('items'));
        }

        // Full page (phone "Notifications" menu link) — mark everything read on arrival.
        auth()->user()->unreadNotifications->markAsRead();

        return view('notifications.index', compact('items'));
    }

    /** Mark everything read — clears the bell badge. */
    public function seen(): JsonResponse
    {
        auth()->user()->unreadNotifications->markAsRead();

        return response()->json(['ok' => true]);
    }
}
