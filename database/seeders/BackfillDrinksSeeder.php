<?php

namespace Database\Seeders;

use App\Models\Drink;
use App\Models\Spec;
use App\Support\DrinkMatcher;
use Illuminate\Database\Seeder;

/**
 * One-time (idempotent) backfill: link every spec that doesn't yet have a drink
 * to a canonical drink, grouping by exact normalized title. Safe to re-run — it
 * only touches specs where drink_id is null, then recounts all drinks.
 *
 * Run locally: php artisan db:seed --class=BackfillDrinksSeeder
 * Run on prod: same, via the Laravel Cloud Commands tab.
 */
class BackfillDrinksSeeder extends Seeder
{
    public function run(): void
    {
        $matcher = app(DrinkMatcher::class);

        Spec::whereNull('drink_id')->orderBy('id')->chunkById(200, function ($specs) use ($matcher) {
            foreach ($specs as $spec) {
                $drink = $matcher->findOrCreateByName($spec->title, $spec->category);
                $spec->update(['drink_id' => $drink->id]);
            }
        });

        // Refresh every drink's denormalized public-spec count.
        Drink::query()->each(fn (Drink $drink) => $drink->recountSpecs());
    }
}
