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

        // Load a generous page so the on-page category filter has specs to work with.
        $library = Spec::query()
            ->where('is_public', true)
            ->with(['user', 'ingredients'])
            ->orderByDesc('saves_count')
            ->latest()
            ->paginate(24);

        // Distinct categories actually in use — drives the (alphabetical) filter chips.
        $categories = Spec::query()
            ->where('is_public', true)
            ->whereNotNull('category')
            ->distinct()
            ->orderBy('category')
            ->pluck('category');

        $stats = [
            'public' => Spec::where('is_public', true)->count(),
            'saves'  => (int) Spec::where('is_public', true)->sum('saves_count'),
            'week'   => Spec::where('is_public', true)->where('created_at', '>=', now()->subWeek())->count(),
        ];

        // Spec ids already on the current user's shelf (so cards can show saved state).
        $savedIds = auth()->check()
            ? auth()->user()->savedSpecs()->pluck('specs.id')->all()
            : [];

        return view('home', compact('trending', 'library', 'categories', 'stats', 'savedIds'));
    }
}
