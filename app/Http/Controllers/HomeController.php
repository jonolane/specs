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

        $library = Spec::query()
            ->where('is_public', true)
            ->with(['user', 'ingredients'])
            ->orderByDesc('saves_count')
            ->latest()
            ->paginate(12);

        return view('home', compact('trending', 'library'));
    }
}
