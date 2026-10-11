<?php

namespace Database\Seeders;

use App\Models\Spec;
use App\Models\User;
use App\Support\DrinkMatcher;
use App\Support\SpecTagger;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * TEMPORARY bulk data for testing the Library (infinite scroll + filtering).
 * All specs are owned by dedicated throwaway users, so cleanup is one command:
 *
 *   php artisan db:seed --class=DemoBulkSeeder            # add demo data
 *   php artisan tinker --execute="(new \Database\Seeders\DemoBulkSeeder)->purge();"  # remove it
 *
 * Not registered in DatabaseSeeder — run it manually.
 */
class DemoBulkSeeder extends Seeder
{
    protected array $botUsers = ['tastetester', 'mixwell', 'barcart', 'cocktailbot'];

    public function run(): void
    {
        $matcher = app(DrinkMatcher::class);
        $tagger = app(SpecTagger::class);
        $users = collect($this->botUsers)->map(fn ($u) => $this->user($u))->values();

        // Build a big, distinct set so infinite scroll actually has many pages to page through.
        $base = $this->drinks();
        $all = $base;
        $mods = ['Smoked', 'Spiced', 'Maple', 'Barrel-Aged', 'Frozen', 'Mezcal', 'Coconut', 'Spicy', 'Cold-Brew', 'Autumn', 'Winter', 'Reserve'];
        foreach ($mods as $m) {
            foreach (array_slice($base, 0, 10) as $d) {
                $d['name'] = $m.' '.$d['name'];
                $all[] = $d;
            }
        }

        $i = 0;
        foreach ($all as $d) {
            // a few versions for the first handful (tests grouping), one each for the rest (tests volume)
            $versions = $i < 6 ? 3 : 1;
            for ($v = 0; $v < $versions; $v++) {
                $this->make($users[($i + $v) % $users->count()], $d, $matcher, $tagger);
            }
            $i++;
        }

        $this->command?->info('Seeded bulk demo specs across '.count($all).' drinks.');
    }

    // Remove everything this seeder created.
    public function purge(): void
    {
        Spec::whereHas('user', fn ($q) => $q->whereIn('username', $this->botUsers))->get()
            ->each(function (Spec $s) {
                $drink = $s->drink;
                $s->delete();
                $drink?->recountSpecs();
                $drink?->recomputeTags();
            });
        \App\Models\Drink::where('specs_count', 0)->delete();
        User::whereIn('username', $this->botUsers)->delete();
    }

    protected function user(string $u): User
    {
        return User::firstOrCreate(
            ['username' => $u],
            ['name' => Str::title($u), 'email' => 'seed_'.$u.'@guest.local', 'password' => bcrypt(Str::random(32)), 'is_guest' => true],
        );
    }

    protected function make(User $user, array $d, DrinkMatcher $matcher, SpecTagger $tagger): void
    {
        $base = collect($d['ings'])->map(fn ($x) => $x[2] ?? null)->first(fn ($t) => ! empty($t));
        $drink = $matcher->findOrCreateByName($d['name']);

        $spec = Spec::create([
            'user_id'     => $user->id,
            'drink_id'    => $drink->id,
            'title'       => $d['name'],
            'slug'        => Str::slug($d['name']).'-'.Str::lower(Str::random(6)),
            'glass'       => $d['glass'],
            'base_spirit' => $base,
            'method'      => $d['method'],
            'garnish'     => $d['garnish'],
            'is_public'   => true,
        ]);

        foreach ($d['ings'] as $pos => $row) {
            $spec->ingredients()->create([
                'amount'      => $row[0], 'unit' => $row[1],
                'spirit_type' => $row[2] ?? null, 'bottle' => $row[3] ?? null,
                'is_custom'   => false, 'position' => $pos,
            ]);
        }

        $spec->tags = $tagger->forSpec($spec->fresh('ingredients'));
        $spec->save();
        $drink->recountSpecs();
        $drink->recomputeTags();
    }

    protected function drinks(): array
    {
        return [
            ['name' => 'Old Fashioned', 'glass' => 'Rocks', 'method' => 'Stirred', 'garnish' => 'Orange twist', 'ings' => [[2, 'oz', 'Bourbon', 'Buffalo Trace'], [0.25, 'oz', 'Demerara Syrup'], [2, 'dash', 'Angostura Bitters']]],
            ['name' => 'Margarita', 'glass' => 'Rocks', 'method' => 'Shaken', 'garnish' => 'Lime wheel', 'ings' => [[2, 'oz', 'Blanco Tequila'], [1, 'oz', 'Triple Sec'], [0.75, 'oz', 'Lime Juice']]],
            ['name' => 'Daiquiri', 'glass' => 'Coupe', 'method' => 'Shaken', 'garnish' => 'Lime wheel', 'ings' => [[2, 'oz', 'White Rum'], [0.75, 'oz', 'Lime Juice'], [0.75, 'oz', 'Simple Syrup']]],
            ['name' => 'Negroni', 'glass' => 'Rocks', 'method' => 'Stirred', 'garnish' => 'Orange twist', 'ings' => [[1, 'oz', 'Gin'], [1, 'oz', 'Campari'], [1, 'oz', 'Sweet Vermouth']]],
            ['name' => 'Whiskey Sour', 'glass' => 'Coupe', 'method' => 'Dry shake', 'garnish' => 'Luxardo cherry', 'ings' => [[2, 'oz', 'Bourbon'], [0.75, 'oz', 'Lemon Juice'], [0.75, 'oz', 'Simple Syrup'], [null, null, 'Egg White']]],
            ['name' => 'Manhattan', 'glass' => 'Coupe', 'method' => 'Stirred', 'garnish' => 'Luxardo cherry', 'ings' => [[2, 'oz', 'Rye Whiskey'], [1, 'oz', 'Sweet Vermouth'], [2, 'dash', 'Angostura Bitters']]],
            ['name' => 'Martini', 'glass' => 'Martini', 'method' => 'Stirred', 'garnish' => 'Lemon twist', 'ings' => [[2.5, 'oz', 'Gin'], [0.5, 'oz', 'Dry Vermouth'], [1, 'dash', 'Orange Bitters']]],
            ['name' => 'Mojito', 'glass' => 'Highball', 'method' => 'Built in glass', 'garnish' => 'Mint sprig', 'ings' => [[2, 'oz', 'White Rum'], [0.75, 'oz', 'Lime Juice'], [0.5, 'oz', 'Simple Syrup'], [2, 'oz', 'Soda Water']]],
            ['name' => 'Tom Collins', 'glass' => 'Collins', 'method' => 'Built in glass', 'garnish' => 'Lemon wheel', 'ings' => [[2, 'oz', 'Gin'], [0.75, 'oz', 'Lemon Juice'], [0.5, 'oz', 'Simple Syrup'], [2, 'oz', 'Soda Water']]],
            ['name' => 'Moscow Mule', 'glass' => 'Highball', 'method' => 'Built in glass', 'garnish' => 'Lime wedge', 'ings' => [[2, 'oz', 'Vodka'], [0.5, 'oz', 'Lime Juice'], [4, 'oz', 'Ginger Beer']]],
            ['name' => 'Paloma', 'glass' => 'Highball', 'method' => 'Built in glass', 'garnish' => 'Grapefruit peel', 'ings' => [[2, 'oz', 'Blanco Tequila'], [0.5, 'oz', 'Lime Juice'], [4, 'oz', 'Grapefruit Soda']]],
            ['name' => 'Aperol Spritz', 'glass' => 'Wine', 'method' => 'Built in glass', 'garnish' => 'Orange slice', 'ings' => [[3, 'oz', 'Prosecco'], [2, 'oz', 'Aperol'], [1, 'oz', 'Soda Water']]],
            ['name' => 'French 75', 'glass' => 'Flute', 'method' => 'Shaken', 'garnish' => 'Lemon twist', 'ings' => [[1, 'oz', 'Gin'], [0.5, 'oz', 'Lemon Juice'], [0.5, 'oz', 'Simple Syrup'], [3, 'oz', 'Champagne']]],
            ['name' => 'Espresso Martini', 'glass' => 'Coupe', 'method' => 'Shaken', 'garnish' => 'Coffee beans', 'ings' => [[2, 'oz', 'Vodka'], [1, 'oz', 'Coffee Liqueur'], [1, 'oz', 'Espresso'], [0.25, 'oz', 'Simple Syrup']]],
            ['name' => 'Mai Tai', 'glass' => 'Rocks', 'method' => 'Shaken', 'garnish' => 'Mint sprig', 'ings' => [[2, 'oz', 'Aged Rum'], [0.75, 'oz', 'Lime Juice'], [0.5, 'oz', 'Orange Curaçao'], [0.5, 'oz', 'Orgeat']]],
            ['name' => 'Jungle Bird', 'glass' => 'Rocks', 'method' => 'Shaken', 'garnish' => 'Pineapple', 'ings' => [[1.5, 'oz', 'Aged Rum'], [0.75, 'oz', 'Campari'], [1.5, 'oz', 'Pineapple Juice'], [0.5, 'oz', 'Lime Juice']]],
            ['name' => 'Sidecar', 'glass' => 'Coupe', 'method' => 'Shaken', 'garnish' => 'Orange twist', 'ings' => [[2, 'oz', 'Cognac'], [0.75, 'oz', 'Triple Sec'], [0.75, 'oz', 'Lemon Juice']]],
            ['name' => 'Gimlet', 'glass' => 'Coupe', 'method' => 'Shaken', 'garnish' => 'Lime wheel', 'ings' => [[2, 'oz', 'Gin'], [0.75, 'oz', 'Lime Juice'], [0.75, 'oz', 'Simple Syrup']]],
            ['name' => 'Boulevardier', 'glass' => 'Rocks', 'method' => 'Stirred', 'garnish' => 'Orange twist', 'ings' => [[1.5, 'oz', 'Bourbon'], [1, 'oz', 'Campari'], [1, 'oz', 'Sweet Vermouth']]],
            ['name' => 'Sazerac', 'glass' => 'Rocks', 'method' => 'Stirred', 'garnish' => 'Lemon twist', 'ings' => [[2, 'oz', 'Rye Whiskey'], [0.25, 'oz', 'Simple Syrup'], [3, 'dash', 'Peychaud’s Bitters'], [1, 'rinse', 'Absinthe']]],
            ['name' => 'Last Word', 'glass' => 'Coupe', 'method' => 'Shaken', 'garnish' => 'Luxardo cherry', 'ings' => [[0.75, 'oz', 'Gin'], [0.75, 'oz', 'Green Chartreuse'], [0.75, 'oz', 'Maraschino Liqueur'], [0.75, 'oz', 'Lime Juice']]],
            ['name' => 'Clover Club', 'glass' => 'Coupe', 'method' => 'Dry shake', 'garnish' => 'Raspberry', 'ings' => [[2, 'oz', 'Gin'], [0.5, 'oz', 'Lemon Juice'], [0.5, 'oz', 'Raspberry Syrup'], [null, null, 'Egg White']]],
            ['name' => 'Cosmopolitan', 'glass' => 'Coupe', 'method' => 'Shaken', 'garnish' => 'Lime wheel', 'ings' => [[1.5, 'oz', 'Vodka'], [1, 'oz', 'Triple Sec'], [0.5, 'oz', 'Lime Juice'], [0.5, 'oz', 'Cranberry Juice']]],
            ['name' => 'Dark ’n’ Stormy', 'glass' => 'Highball', 'method' => 'Built in glass', 'garnish' => 'Lime wedge', 'ings' => [[2, 'oz', 'Aged Rum'], [4, 'oz', 'Ginger Beer'], [0.5, 'oz', 'Lime Juice']]],
            ['name' => 'Bee’s Knees', 'glass' => 'Coupe', 'method' => 'Shaken', 'garnish' => 'Lemon twist', 'ings' => [[2, 'oz', 'Gin'], [0.75, 'oz', 'Lemon Juice'], [0.75, 'oz', 'Honey Syrup']]],
            ['name' => 'Penicillin', 'glass' => 'Rocks', 'method' => 'Shaken', 'garnish' => 'Candied ginger', 'ings' => [[2, 'oz', 'Scotch'], [0.75, 'oz', 'Lemon Juice'], [0.75, 'oz', 'Honey Syrup']]],
            ['name' => 'Pisco Sour', 'glass' => 'Coupe', 'method' => 'Dry shake', 'garnish' => 'Angostura', 'ings' => [[2, 'oz', 'Pisco'], [0.75, 'oz', 'Lime Juice'], [0.75, 'oz', 'Simple Syrup'], [null, null, 'Egg White']]],
            ['name' => 'Irish Coffee', 'glass' => 'Mug', 'method' => 'Built in glass', 'garnish' => 'Whipped cream', 'ings' => [[1.5, 'oz', 'Irish Whiskey'], [4, 'oz', 'Coffee'], [0.5, 'oz', 'Demerara Syrup'], [1, 'oz', 'Cream']]],
            ['name' => 'Garden Spritz', 'glass' => 'Highball', 'method' => 'Built in glass', 'garnish' => 'Mint sprig', 'ings' => [[2, 'oz', 'Zero-proof Aperitivo', null], [3, 'oz', 'Soda Water'], [0.75, 'oz', 'Lime Juice']]],
            ['name' => 'Virgin Mojito', 'glass' => 'Highball', 'method' => 'Built in glass', 'garnish' => 'Mint sprig', 'ings' => [[0.75, 'oz', 'Lime Juice'], [0.5, 'oz', 'Simple Syrup'], [4, 'oz', 'Soda Water']]],
        ];
    }
}
