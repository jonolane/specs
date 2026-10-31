<?php

namespace App\Http\Controllers;

use App\Models\SpecSend;
use App\Models\User;
use App\Notifications\NewFollowerNotification;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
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
            ->with(['user', 'ingredients', 'drink'])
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
    /**
     * Recipient picker data for the "Send a spec" modal. Returns a small, bounded set — never the whole
     * follow graph — so it scales no matter how many people you follow:
     *   - no `q`  → a ranked "Suggested" bootstrap (people you've recently sent to, then recent follows).
     *   - with `q`→ a server-side search across your follows (name or @handle), capped.
     * Everyone returned is someone the viewer follows (you can only send to people you follow).
     */
    public function recipients(Request $request): JsonResponse
    {
        $me = auth()->user();
        $term = trim((string) $request->query('q', ''));

        $people = $term !== ''
            ? $this->searchRecipients($me, $term)
            : $this->suggestedRecipients($me);

        return response()->json([
            'recipients' => $people->map(fn ($u) => [
                'id'       => $u->id,
                'name'     => $u->name,
                'username' => $u->username,
                'avatar'   => $u->avatar,
                'initial'  => strtoupper(substr($u->name ?? '?', 0, 1)),
            ])->values(),
        ]);
    }

    private const RECIPIENT_COLS = ['users.id', 'users.name', 'users.username', 'users.avatar'];

    /** Bootstrap set: recent send-recipients first, then most-recent follows. Small + bounded — kept to a
     *  few so the modal stays compact on phones; everyone else is reachable through search. */
    private function suggestedRecipients(User $me, int $limit = 3): Collection
    {
        $recentIds = SpecSend::where('sender_id', $me->id)
            ->orderByDesc('created_at')
            ->pluck('recipient_id')->unique()->take($limit)->values();

        $recent = $recentIds->isNotEmpty()
            ? $me->following()->whereIn('users.id', $recentIds)->get(self::RECIPIENT_COLS)
                ->sortBy(fn ($u) => $recentIds->search($u->id))->values()
            : collect();

        $fill = $me->following()
            ->when($recentIds->isNotEmpty(), fn ($q) => $q->whereNotIn('users.id', $recentIds))
            ->orderByPivot('created_at', 'desc')
            ->limit($limit)
            ->get(self::RECIPIENT_COLS);

        return $recent->concat($fill)->unique('id')->take($limit)->values();
    }

    /** Server-side search across the viewer's follows, most-recently-followed first. Bounded. */
    private function searchRecipients(User $me, string $term, int $limit = 20): Collection
    {
        $needle = '%'.mb_strtolower($term).'%';

        return $me->following()
            ->where(function ($w) use ($needle) {
                $w->whereRaw('lower(users.name) like ?', [$needle])
                    ->orWhereRaw('lower(users.username) like ?', [$needle]);
            })
            ->orderByPivot('created_at', 'desc')
            ->limit($limit)
            ->get(self::RECIPIENT_COLS);
    }
}
