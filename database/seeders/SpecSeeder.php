<?php

namespace Database\Seeders;

use App\Models\Spec;
use App\Models\User;
use App\Support\DrinkMatcher;
use App\Support\SpecTagger;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SpecSeeder extends Seeder
{
    /**
     * Demo cocktail specs for the home feed. Idempotent: matched by slug, so
     * re-running refreshes fields + ingredients in place (and repairs any rows
     * left blank by the spec_ingredients restructure).
     *
     * Ingredient shape: [amount, unit, spirit_type, bottle(optional), custom(optional)].
     * Units: oz, dash, bsp, tsp, part. base_spirit is derived (first spirit_type).
     */
    public function run(): void
    {
        $jono = $this->user('jonolane');
        $night = $this->user('nightcap');

        $specs = [
            [
                'user' => $jono, 'title' => 'Vieux Carré', 'category' => 'Classics',
                'glass' => 'Rocks', 'method' => 'Stirred', 'garnish' => 'Lemon twist',
                'notes' => 'New Orleans classic — split-base, stirred and boozy.',
                'ingredients' => [
                    [0.75, 'oz', 'Rye Whiskey', 'Rittenhouse'],
                    [0.75, 'oz', 'Cognac', 'Rémy Martin VSOP'],
                    [0.75, 'oz', 'Sweet Vermouth', 'Carpano Antica'],
                    [0.25, 'oz', 'Bénédictine'],
                    [2, 'dash', 'Peychaud’s Bitters'],
                    [2, 'dash', 'Angostura Bitters'],
                ],
            ],
            [
                'user' => $night, 'title' => 'Negroni', 'category' => 'Classics',
                'glass' => 'Rocks', 'method' => 'Stirred', 'garnish' => 'Orange twist',
                'notes' => 'Equal parts. Stir over a big cube.',
                'ingredients' => [
                    [1, 'oz', 'Gin', 'Tanqueray'],
                    [1, 'oz', 'Campari'],
                    [1, 'oz', 'Sweet Vermouth', 'Carpano Antica'],
                ],
            ],
            [
                'user' => $night, 'title' => 'Daiquiri', 'category' => 'Rum',
                'glass' => 'Coupe', 'method' => 'Shaken', 'garnish' => 'Lime wheel',
                'notes' => 'Shake hard, fine-strain.',
                'ingredients' => [
                    [2, 'oz', 'White Rum'],
                    [0.75, 'oz', 'Lime Juice'],
                    [0.75, 'oz', 'Simple Syrup'],
                ],
            ],
            [
                'user' => $night, 'title' => 'Whiskey Sour', 'category' => 'Sours',
                'glass' => 'Coupe', 'method' => 'Dry shake', 'garnish' => 'Luxardo cherry',
                'notes' => 'Dry shake for a silky egg-white cap.',
                'ingredients' => [
                    [2, 'oz', 'Bourbon', 'Buffalo Trace'],
                    [0.75, 'oz', 'Lemon Juice'],
                    [0.75, 'oz', 'Simple Syrup'],
                    [null, null, 'Egg White'],
                ],
            ],
            [
                'user' => $night, 'title' => 'Margarita', 'category' => 'Agave',
                'glass' => 'Rocks', 'method' => 'Shaken', 'garnish' => 'Lime wheel',
                'notes' => 'Salt half the rim.',
                'ingredients' => [
                    [2, 'oz', 'Blanco Tequila', 'Espolòn Blanco'],
                    [1, 'oz', 'Triple Sec'],
                    [0.75, 'oz', 'Lime Juice'],
                ],
            ],
            [
                'user' => $night, 'title' => 'Garden Spritz', 'category' => 'Zero-proof',
                'glass' => 'Highball', 'method' => 'Built in glass', 'garnish' => 'Mint sprig',
                'notes' => 'Bright and bitter, no booze. Build over ice.',
                'ingredients' => [
                    [2, 'oz', 'Zero-proof Aperitivo', null, true],
                    [3, 'oz', 'Soda Water'],
                    [0.75, 'oz', 'Lime Juice'],
                ],
            ],
            [
                'user' => $night, 'title' => 'Paper Plane', 'category' => 'Bourbon',
                'glass' => 'Coupe', 'method' => 'Shaken', 'garnish' => 'None',
                'notes' => 'Equal parts modern classic.',
                'ingredients' => [
                    [0.75, 'oz', 'Bourbon', 'Buffalo Trace'],
                    [0.75, 'oz', 'Aperol'],
                    [0.75, 'oz', 'Amaro Nonino', null, true],
                    [0.75, 'oz', 'Lemon Juice'],
                ],
            ],
        ];

        foreach ($specs as $data) {
            $this->seedSpec($data);
        }
    }

    protected function user(string $username): User
    {
        return User::firstOrCreate(
            ['username' => $username],
            [
                'name'     => Str::title($username),
                'email'    => 'seed_'.$username.'@guest.local',
                'password' => bcrypt(Str::random(32)),
                'is_guest' => true,
            ],
        );
    }

    protected function seedSpec(array $data): void
    {
        $slug = Str::slug($data['title']);

        $baseSpirit = collect($data['ingredients'])
            ->map(fn ($i) => $i[2] ?? null)
            ->first(fn ($type) => ! empty($type));

        // Link to (or create) the canonical drink for this title.
        $drink = app(DrinkMatcher::class)->findOrCreateByName($data['title'], $data['category']);

        $spec = Spec::updateOrCreate(
            ['slug' => $slug],
            [
                'user_id'     => $data['user']->id,
                'drink_id'    => $drink->id,
                'title'       => $data['title'],
                'category'    => $data['category'],
                'glass'       => $data['glass'],
                'base_spirit' => $baseSpirit,
                'method'      => $data['method'] ?? null,
                'garnish'     => $data['garnish'] ?? null,
                'notes'       => $data['notes'] ?? null,
                'is_public'   => true,
            ],
        );

        $spec->ingredients()->delete();

        foreach ($data['ingredients'] as $pos => $row) {
            $spec->ingredients()->create([
                'amount'      => $row[0] ?? null,
                'unit'        => $row[1] ?? null,
                'spirit_type' => $row[2] ?? null,
                'bottle'      => $row[3] ?? null,
                'is_custom'   => $row[4] ?? false,
                'position'    => $pos,
            ]);
        }

        $spec->tags = app(SpecTagger::class)->forSpec($spec->fresh('ingredients'));
        $spec->save();

        $drink->recountSpecs();
        $drink->recomputeTags();
    }
}
