<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\NewFollowerNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Public profile at /@handle. Readable by anyone; the owner also sees their private specs
     * and the "finish your profile" prompt.
     */
    public function show(string $username): View
    {
        $user = User::where('username', $username)->firstOrFail();

        $viewer = auth()->user();
        $isOwner = $viewer && $viewer->id === $user->id;

        $specs = $user->specs()
            ->when(! $isOwner, fn ($q) => $q->where('is_public', true))
            ->with(['user', 'ingredients'])
            ->orderByDesc('saves_count')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $stats = [
            'specs'     => $user->specs()->where('is_public', true)->count(),
            'saves'     => (int) $user->specs()->where('is_public', true)->sum('saves_count'),
            'followers' => $user->followers()->count(),
            'following' => $user->following()->count(),
        ];

        // Relationship from the viewer's perspective toward this profile.
        $isFollowing = $viewer ? $viewer->isFollowing($user) : false;   // viewer → user
        $followsYou  = $viewer && ! $isOwner ? $user->isFollowing($viewer) : false; // user → viewer

        // Save buttons on the spec cards need the viewer's saved ids (same pattern as elsewhere).
        $savedIds = auth()->check()
            ? auth()->user()->savedSpecs()->pluck('specs.id')->all()
            : [];

        $showPrompt = $isOwner && ! $user->bio && ! $user->profile_prompt_dismissed;

        // Rotating banner: advance one step through the set on every profile visit (per browser session).
        $banners = ['cov-check', 'cov-min', 'cov-dots'];
        $bi = (int) session('sp_banner_i', 0);
        session(['sp_banner_i' => $bi + 1]);
        $coverClass = $banners[$bi % count($banners)];

        return view('users.show', compact(
            'user', 'specs', 'stats', 'isOwner', 'isFollowing', 'followsYou', 'savedIds', 'showPrompt', 'coverClass'
        ));
    }

    /**
     * Follow / unfollow a user. Mirrors SpecController@toggleSave: toggle the pivot, return JSON
     * for AJAX (so the button updates in place), else redirect back with a 303 for Turbo.
     */
    public function toggleFollow(Request $request, User $user)
    {
        abort_if($user->id === auth()->id(), 403); // can't follow yourself

        auth()->user()->following()->toggle($user->id);
        $following = auth()->user()->following()->whereKey($user->id)->exists();

        if ($following) {
            $user->notify(new NewFollowerNotification(auth()->user()));
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'following'       => $following,
                'followers_count' => $user->followers()->count(),
            ]);
        }

        return back(303);
    }

    /** List pages for a profile's connections (public). */
    public function followers(string $username): View
    {
        $user = User::where('username', $username)->firstOrFail();
        $people = $user->followers()->orderByDesc('follows.created_at')->paginate(30);

        return $this->connections($user, $people, 'Followers');
    }

    public function following(string $username): View
    {
        $user = User::where('username', $username)->firstOrFail();
        $people = $user->following()->orderByDesc('follows.created_at')->paginate(30);

        return $this->connections($user, $people, 'Following');
    }

    protected function connections(User $user, $people, string $title): View
    {
        $viewer = auth()->user();
        $followingIds = $viewer ? $viewer->following()->pluck('users.id')->all() : [];

        return view('users.connections', compact('user', 'people', 'title', 'followingIds'));
    }

    /** JSON of who you follow — the send-modal recipient picker. */
    public function recipients(): JsonResponse
    {
        $people = auth()->user()->following()
            ->orderBy('name')
            ->get(['users.id', 'name', 'username', 'avatar'])
            ->map(fn ($u) => [
                'id'       => $u->id,
                'name'     => $u->name,
                'username' => $u->username,
                'avatar'   => $u->avatar,
                'initial'  => strtoupper(substr($u->name ?? '?', 0, 1)),
            ]);

        return response()->json(['recipients' => $people]);
    }
}
