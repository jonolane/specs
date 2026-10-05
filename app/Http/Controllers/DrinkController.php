<?php

namespace App\Http\Controllers;

use App\Models\Drink;
use App\Support\DrinkMatcher;
use Illuminate\Http\Request;

class DrinkController extends Controller
{
    // Drink page — every version (spec) of one canonical drink.
    public function show(Drink $drink)
    {
        // Public versions, plus the viewer's own private ones, best-first.
        $versions = $drink->specs()
            ->where(function ($q) {
                $q->where('is_public', true);
                if (auth()->check()) {
                    $q->orWhere('user_id', auth()->id());
                }
            })
            ->with(['user', 'ingredients'])
            ->orderByDesc('saves_count')
            ->latest()
            ->limit(120)
            ->get();

        // Spirit filter options actually present among these versions.
        $spirits = $versions->pluck('base_spirit')->filter()->unique()->sort()->values();

        $savedIds = auth()->check()
            ? auth()->user()->savedSpecs()->pluck('specs.id')->all()
            : [];

        return view('drinks.show', compact('drink', 'versions', 'spirits', 'savedIds'));
    }

    // Live match for the New Spec name field: the best suggestion + a list for the combobox.
    public function match(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        if ($q === '') {
            return response()->json(['suggestion' => ['kind' => 'none', 'drink' => null], 'results' => []]);
        }

        $c = app(DrinkMatcher::class)->classify($q);

        $results = Drink::where('specs_count', '>', 0)
            ->whereRaw('lower(name) like ?', ['%'.strtolower($q).'%'])
            ->orderByDesc('specs_count')
            ->limit(8)
            ->get()
            ->map(fn (Drink $d) => ['id' => $d->id, 'name' => $d->name, 'specs_count' => $d->specs_count]);

        return response()->json([
            'suggestion' => [
                'kind'  => $c['kind'],
                'drink' => $c['drink']
                    ? ['id' => $c['drink']->id, 'name' => $c['drink']->name, 'specs_count' => $c['drink']->specs_count]
                    : null,
            ],
            'results' => $results,
        ]);
    }
}
