<?php

namespace Database\Seeders;

use App\Models\Spec;
use App\Models\SpecIngredient;
use App\Models\User;
use App\Support\DrinkMatcher;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Seeds a batch of canonical classic cocktails under an official "Specs" house account, so a fresh
 * environment has a populated, credible feed on day one (and canonical drinks for photos to hang off).
 *
 * Idempotent: the house account is firstOrCreate'd and a classic is skipped if it already exists under it.
 * Photos are NOT set here — attach them to the DRINKS via `DrinkImageSeeder` so every future user version
 * of the same drink inherits the image too.
 *
 *   php artisan db:seed --class=ClassicsSeeder --force
 */
class ClassicsSeeder extends Seeder
{
    public function run(): void
    {
        $house = User::firstOrCreate(
            ['username' => 'specs'],
            [
                'name'     => 'Specs',
                'email'    => 'house@specs.app',
                'password' => Hash::make(Str::random(40)), // login-less house account
                'bio'      => 'Official account — the classics, by the book.',
            ]
        );

        $matcher = new DrinkMatcher();

        foreach ($this->classics() as $c) {
            if (Spec::where('user_id', $house->id)->where('title', $c['title'])->exists()) {
                continue; // already seeded
            }

            $drink = $matcher->findOrCreateByName($c['title'], $c['category'] ?? null);

            $spec = Spec::create([
                'user_id'     => $house->id,
                'drink_id'    => $drink->id,
                'title'       => $c['title'],
                'slug'        => $this->uniqueSlug($c['title']),
                'category'    => $c['category'] ?? null,
                'glass'       => $c['glass'],
                'base_spirit' => $c['base'],
                'method'      => $c['method'],
                'garnish'     => $c['garnish'],
                'tags'        => $c['tags'],
                'is_public'   => true,
            ]);

            foreach ($c['ingredients'] as $pos => $ing) {
                SpecIngredient::create([
                    'spec_id'     => $spec->id,
                    'amount'      => $ing[0],
                    'unit'        => $ing[1],
                    'spirit_type' => $ing[2],
                    'is_custom'   => false,
                    'position'    => $pos,
                ]);
            }

            $drink->recountSpecs();
            $drink->recomputeTags();
            $this->command?->line('seeded '.$c['title']);
        }

        $this->command?->info('ClassicsSeeder done (house account @specs).');
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title);
        $slug = $base;
        $n = 2;
        while (Spec::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    /** [amount, unit, ingredient]. amount null = "to top". Standard specs, by the book. */
    private function classics(): array
    {
        return [
            ['title' => 'Old Fashioned', 'glass' => 'Rocks', 'method' => 'Stirred', 'garnish' => 'Orange peel', 'base' => 'Bourbon', 'tags' => ['Boozy', 'Whiskey'],
                'ingredients' => [[2, 'oz', 'Bourbon'], [0.5, 'oz', 'Simple Syrup'], [2, 'dash', 'Angostura Bitters']]],
            ['title' => 'Margarita', 'glass' => 'Coupe', 'method' => 'Shaken', 'garnish' => 'Lime wheel, salt rim', 'base' => 'Tequila', 'tags' => ['Sour', 'Tequila'],
                'ingredients' => [[2, 'oz', 'Blanco Tequila'], [1, 'oz', 'Lime Juice'], [0.75, 'oz', 'Triple Sec']]],
            ['title' => 'Negroni', 'glass' => 'Rocks', 'method' => 'Stirred', 'garnish' => 'Orange peel', 'base' => 'Gin', 'tags' => ['Bitter', 'Gin'],
                'ingredients' => [[1, 'oz', 'Gin'], [1, 'oz', 'Campari'], [1, 'oz', 'Sweet Vermouth']]],
            ['title' => 'Daiquiri', 'glass' => 'Coupe', 'method' => 'Shaken', 'garnish' => 'Lime wheel', 'base' => 'Rum', 'tags' => ['Sour', 'Rum'],
                'ingredients' => [[2, 'oz', 'White Rum'], [1, 'oz', 'Lime Juice'], [0.75, 'oz', 'Simple Syrup']]],
            ['title' => 'Whiskey Sour', 'glass' => 'Coupe', 'method' => 'Shaken', 'garnish' => 'Cherry, orange', 'base' => 'Bourbon', 'tags' => ['Sour', 'Whiskey'],
                'ingredients' => [[2, 'oz', 'Bourbon'], [0.75, 'oz', 'Lemon Juice'], [0.75, 'oz', 'Simple Syrup']]],
            ['title' => 'Manhattan', 'glass' => 'Coupe', 'method' => 'Stirred', 'garnish' => 'Cherry', 'base' => 'Rye', 'tags' => ['Boozy', 'Whiskey'],
                'ingredients' => [[2, 'oz', 'Rye'], [1, 'oz', 'Sweet Vermouth'], [2, 'dash', 'Angostura Bitters']]],
            ['title' => 'Mojito', 'glass' => 'Highball', 'method' => 'Build', 'garnish' => 'Mint sprig', 'base' => 'Rum', 'tags' => ['Refreshing', 'Rum'],
                'ingredients' => [[2, 'oz', 'White Rum'], [1, 'oz', 'Lime Juice'], [0.75, 'oz', 'Simple Syrup'], [8, 'leaves', 'Mint'], [null, 'top', 'Club Soda']]],
            ['title' => 'Martini', 'glass' => 'Martini', 'method' => 'Stirred', 'garnish' => 'Olive or lemon twist', 'base' => 'Gin', 'tags' => ['Boozy', 'Gin'],
                'ingredients' => [[2.5, 'oz', 'Gin'], [0.5, 'oz', 'Dry Vermouth'], [1, 'dash', 'Orange Bitters']]],
            ['title' => 'Moscow Mule', 'glass' => 'Highball', 'method' => 'Build', 'garnish' => 'Lime wedge', 'base' => 'Vodka', 'tags' => ['Refreshing', 'Vodka'],
                'ingredients' => [[2, 'oz', 'Vodka'], [0.5, 'oz', 'Lime Juice'], [null, 'top', 'Ginger Beer']]],
            ['title' => 'Tom Collins', 'glass' => 'Highball', 'method' => 'Build', 'garnish' => 'Lemon, cherry', 'base' => 'Gin', 'tags' => ['Refreshing', 'Gin'],
                'ingredients' => [[2, 'oz', 'Gin'], [1, 'oz', 'Lemon Juice'], [0.5, 'oz', 'Simple Syrup'], [null, 'top', 'Club Soda']]],
            ['title' => 'Aperol Spritz', 'glass' => 'Wine', 'method' => 'Build', 'garnish' => 'Orange slice', 'base' => 'Aperol', 'tags' => ['Bubbly', 'Aperitivo'],
                'ingredients' => [[3, 'oz', 'Prosecco'], [2, 'oz', 'Aperol'], [1, 'oz', 'Club Soda']]],
            ['title' => 'Gimlet', 'glass' => 'Coupe', 'method' => 'Shaken', 'garnish' => 'Lime wheel', 'base' => 'Gin', 'tags' => ['Sour', 'Gin'],
                'ingredients' => [[2, 'oz', 'Gin'], [0.75, 'oz', 'Lime Juice'], [0.75, 'oz', 'Simple Syrup']]],
        ];
    }
}
