<?php

namespace Database\Seeders;

use App\Models\Bottle;
use App\Models\Ingredient;
use Illuminate\Database\Seeder;

/**
 * Seeds the canonical ingredient + bottle vocabulary from the lists the spec form used to hardcode.
 * Everything seeded here is verified=true (it's the curated starting set). Idempotent via updateOrCreate.
 */
class VocabularySeeder extends Seeder
{
    public function run(): void
    {
        $ingredientsByKind = [
            'spirit' => [
                'Gin', 'Vodka', 'Bourbon', 'Rye Whiskey', 'Scotch', 'Irish Whiskey', 'Cognac',
                'Blanco Tequila', 'Reposado Tequila', 'Mezcal', 'White Rum', 'Aged Rum', 'Cachaça', 'Pisco',
                'Sweet Vermouth', 'Dry Vermouth', 'Blanc Vermouth', 'Lillet Blanc', 'Cocchi Americano',
                'Campari', 'Aperol', 'Cynar', 'Fernet-Branca', 'Amaro Averna', 'Amaro Nonino', 'Amaro Montenegro',
                'Suze', 'Galliano', 'Green Chartreuse', 'Yellow Chartreuse', 'Bénédictine', 'Drambuie', 'St-Germain',
                'Maraschino Liqueur', 'Triple Sec', 'Orange Curaçao', 'Coffee Liqueur', 'Amaretto',
                'Crème de Cacao', 'Crème de Violette', 'Grand Marnier', 'Allspice Dram', 'Absinthe',
            ],
            'bitters' => [
                'Angostura Bitters', 'Orange Bitters', 'Peychaud’s Bitters', 'Chocolate Bitters', 'Mole Bitters',
                'Celery Bitters', 'Aromatic Bitters', 'Grapefruit Bitters', 'Cardamom Bitters', 'Black Walnut Bitters',
            ],
            'syrup' => [
                'Simple Syrup', 'Rich Simple Syrup', 'Demerara Syrup', 'Honey Syrup', 'Agave Syrup', 'Maple Syrup',
                'Grenadine', 'Orgeat', 'Falernum', 'Sugar',
            ],
            'juice' => [
                'Lime Juice', 'Lemon Juice', 'Orange Juice', 'Grapefruit Juice', 'Pineapple Juice', 'Cranberry Juice',
            ],
            'top' => [
                'Soda Water', 'Club Soda', 'Tonic Water', 'Prosecco', 'Champagne', 'Sparkling Wine', 'Ginger Beer',
                'Ginger Ale', 'Lemon-Lime Soda', 'Cola', 'Grapefruit Soda',
            ],
            'count' => [
                'Egg White', 'Whole Egg', 'Egg Yolk', 'Sugar Cube', 'Mint Leaves', 'Mint Sprig', 'Lime Wedge',
                'Lemon Wedge', 'Orange Slice', 'Cucumber Slice', 'Strawberry', 'Raspberry', 'Luxardo Cherry',
            ],
            'other' => [
                'Saline Solution', 'Orange Flower Water', 'Rosewater', 'Vanilla Extract', 'Worcestershire Sauce', 'Hot Sauce',
            ],
        ];

        // Which seeded ingredients are single-maker products (bottle field is disabled for these).
        $proprietaryKeys = collect(config('specs.proprietary_ingredients', []))
            ->map(fn ($n) => Ingredient::keyFor($n))
            ->flip();

        $ingredientIdByKey = [];

        foreach ($ingredientsByKind as $kind => $names) {
            foreach ($names as $name) {
                $key = Ingredient::keyFor($name);
                if (isset($ingredientIdByKey[$key])) {
                    continue; // first kind wins on the rare overlap
                }
                $ing = Ingredient::updateOrCreate(
                    ['key' => $key],
                    [
                        'name' => $name,
                        'kind' => $kind,
                        'is_proprietary' => $proprietaryKeys->has($key),
                        'verified' => true,
                    ]
                );
                $ingredientIdByKey[$key] = $ing->id;
            }
        }

        $bottlesByIngredient = [
            'Bourbon' => ['Buffalo Trace', 'Eagle Rare', 'Four Roses', 'Maker’s Mark', 'Wild Turkey 101', 'Woodford Reserve'],
            'Rye Whiskey' => ['Michter’s Rye', 'Old Overholt', 'Rittenhouse', 'Sazerac Rye', 'WhistlePig 10'],
            'Gin' => ['Beefeater', 'Fords', 'Hendrick’s', 'Plymouth', 'Sipsmith', 'Tanqueray'],
            'Sweet Vermouth' => ['Carpano Antica', 'Cocchi di Torino', 'Dolin Rouge', 'Punt e Mes'],
            'Dry Vermouth' => ['Dolin Dry', 'Martini Extra Dry', 'Noilly Prat'],
            'Blanc Vermouth' => ['Cocchi Bianco', 'Dolin Blanc', 'Martini Bianco'],
            'Blanco Tequila' => ['Espolòn Blanco', 'Fortaleza Blanco', 'Ocho Blanco'],
            'Reposado Tequila' => ['Espolòn Reposado', 'Fortaleza Reposado', 'Siete Leguas Reposado'],
            'Mezcal' => ['Banhez', 'Del Maguey Vida', 'Montelobos'],
            'White Rum' => ['Bacardí', 'Flor de Caña 4', 'Plantation 3 Stars', 'Probitas'],
            'Aged Rum' => ['Appleton 12', 'El Dorado 12', 'Plantation OFTD'],
            'Cognac' => ['H by Hine', 'Pierre Ferrand 1840', 'Rémy Martin VSOP'],
            'Scotch' => ['Famous Grouse', 'Johnnie Walker Black', 'Laphroaig 10', 'Monkey Shoulder'],
            'Irish Whiskey' => ['Bushmills', 'Jameson', 'Powers', 'Redbreast 12'],
            'Vodka' => ['Absolut', 'Grey Goose', 'Ketel One', 'Smirnoff', 'Tito’s'],
            'Triple Sec' => ['Cointreau', 'Combier', 'Grand Marnier', 'Pierre Ferrand Dry Curaçao'],
            'Coffee Liqueur' => ['Kahlúa', 'Mr Black', 'Tia Maria'],
            'Amaretto' => ['Disaronno', 'Lazzaroni', 'Luxardo Amaretto'],
            'Cachaça' => ['Avuá', 'Leblon', 'Novo Fogo'],
            'Pisco' => ['Barsol', 'Capel', 'Macchu Pisco'],
        ];

        foreach ($bottlesByIngredient as $ingredientName => $bottles) {
            $ingredientId = $ingredientIdByKey[Ingredient::keyFor($ingredientName)] ?? null;
            foreach ($bottles as $bottleName) {
                Bottle::updateOrCreate(
                    ['key' => Bottle::keyFor($bottleName)],
                    [
                        'name' => $bottleName,
                        'ingredient_id' => $ingredientId,
                        'verified' => true,
                    ]
                );
            }
        }
    }
}
