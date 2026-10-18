<?php

namespace App\Http\Controllers;

class ShelfController extends Controller
{
    // "My Shelf" — specs the user created plus specs they've saved.
    public function index()
    {
        $user = auth()->user();

        $mine = $user->specs()->with('ingredients')->latest()->get();

        $saved = $user->savedSpecs()->with(['user', 'ingredients'])->latest('spec_saves.created_at')->get();

        // "Sent to you" inbox. Mark unread ones read now that they're being viewed.
        $received = $user->receivedSends()->with(['sender', 'spec'])->latest()->get();
        $user->receivedSends()->whereNull('read_at')->update(['read_at' => now()]);

        $savedIds = $user->savedSpecs()->pluck('specs.id')->all();

        return view('shelf', compact('mine', 'saved', 'received', 'savedIds'));
    }
}
