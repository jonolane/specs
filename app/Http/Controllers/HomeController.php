<?php

namespace App\Http\Controllers;

use App\Models\Spec;

class HomeController extends Controller
{
    // The universal landing feed — public specs, readable by everyone (logged in or not).
    public function index()
    {
        $trending = Spec::query()
            ->where('is_public', true)
            ->with('user')
            ->orderByDesc('saves_count')
            ->latest()
            ->take(7)
            ->get();

        // Home shows a capped "Latest pours" teaser — the full browse lives on the Library.
        $library = Spec::query()
            ->where('is_public', true)
            ->with(['user', 'ingredients', 'drink'])
            ->orderByDesc('saves_count')
            ->latest()
            ->take(8)
            ->get();
        $libraryTotal = Spec::where('is_public', true)->count();

        // Filter chips: manual categories when that field is on, else derived style tags.
        $showCat = (bool) config('specs.show_category');
        $categories = $showCat
            ? Spec::query()->where('is_public', true)->whereNotNull('category')->distinct()->orderBy('category')->pluck('category')
            : collect();
        $tags = $showCat
            ? collect()
            : Spec::where('is_public', true)->get(['id', 'tags'])->flatMap(fn ($s) => $s->tags ?? [])->unique()->sort()->values();

        $stats = [
            'public' => Spec::where('is_public', true)->count(),
            'saves'  => (int) Spec::where('is_public', true)->sum('saves_count'),
            'week'   => Spec::where('is_public', true)->where('created_at', '>=', now()->subWeek())->count(),
        ];

        // Spec ids already on the current user's shelf (so cards can show saved state).
        $savedIds = auth()->check()
            ? auth()->user()->savedSpecs()->pluck('specs.id')->all()
            : [];

        return view('home', compact('trending', 'library', 'libraryTotal', 'categories', 'tags', 'showCat', 'stats', 'savedIds'));
    }
}
