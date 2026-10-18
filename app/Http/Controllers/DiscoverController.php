<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DiscoverController extends Controller
{
    /**
     * Discover — find people to follow (search + invite + suggestions). Public; following itself
     * requires auth. Later this page can also host curated drink collections.
     */
    public function index(): View
    {
        $viewer = auth()->user();
        $followingIds = $viewer ? $viewer->following()->pluck('users.id')->all() : [];

        // Suggestions: real (non-guest) accounts the viewer doesn't already follow, newest first.
        $exclude = $followingIds;
        if ($viewer) {
            $exclude[] = $viewer->id;
        }
        $suggestions = User::whereNotNull('username')
            ->where('is_guest', false)
            ->when($exclude, fn ($q) => $q->whereNotIn('id', $exclude))
            ->latest()
            ->limit(12)
            ->get();

        return view('discover', compact('suggestions', 'followingIds'));
    }

    /**
     * AJAX people search (name or @handle). Returns the rendered row partial.
     */
    public function search(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $viewer = auth()->user();

        $results = collect();
        if ($q !== '') {
            $like = '%'.strtolower($q).'%';
            $results = User::whereNotNull('username')
                ->where('is_guest', false)
                ->when($viewer, fn ($qq) => $qq->where('id', '!=', $viewer->id))
                ->where(function ($w) use ($like) {
                    // name/username are plain text columns — lower()+like is case-insensitive on SQLite & PG.
                    $w->whereRaw('lower(name) like ?', [$like])
                        ->orWhereRaw('lower(username) like ?', [$like]);
                })
                ->orderBy('username')
                ->limit(20)
                ->get();
        }

        $followingIds = $viewer ? $viewer->following()->pluck('users.id')->all() : [];

        return view('partials._user-results', compact('results', 'followingIds', 'q'));
    }
}
