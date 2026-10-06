<?php

namespace Database\Seeders;

use App\Models\Drink;
use App\Models\Spec;
use App\Support\DrinkMatcher;
use App\Support\SpecTagger;
use Illuminate\Database\Seeder;

/**
 * One-time (idempotent) backfill for the drink + tag layers:
 *   - link every spec that doesn't yet have a drink (exact normalized title),
 *   - derive style tags for every spec that doesn't have them,
 *   - then recount + recompute tags on all drinks.
 *
 * Safe to re-run. Run locally: php artisan db:seed --class=BackfillDrinksSeeder
 * On prod: same, via the Laravel Cloud Commands tab.
 */
class BackfillDrinksSeeder extends Seeder
{
    public function run(): void
    {
        $matcher = app(DrinkMatcher::class);
        $tagger = app(SpecTagger::class);

        // Link specs to drinks.
        Spec::whereNull('drink_id')->orderBy('id')->chunkById(200, function ($specs) use ($matcher) {
            foreach ($specs as $spec) {
                $drink = $matcher->findOrCreateByName($spec->title, $spec->category);
                $spec->update(['drink_id' => $drink->id]);
            }
        });

        // Derive tags for any spec that doesn't have them yet.
        Spec::whereNull('tags')->with('ingredients')->orderBy('id')->chunkById(200, function ($specs) use ($tagger) {
            foreach ($specs as $spec) {
                $spec->update(['tags' => $tagger->forSpec($spec)]);
            }
        });

        // Refresh each drink's count + aggregated tags.
        Drink::query()->each(function (Drink $drink) {
            $drink->recountSpecs();
            $drink->recomputeTags();
        });
    }
}
