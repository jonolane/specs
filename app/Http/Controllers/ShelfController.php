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

        return view('shelf', compact('mine', 'saved'));
    }
}
