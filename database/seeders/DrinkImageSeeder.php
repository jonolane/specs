<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

/**
 * Curated canonical drink images. Fill in a CC0 source for each drink — either a local file path
 * (while previewing locally) or a direct image URL (so it downloads + hosts on the env's disk,
 * i.e. R2 in production). Entries with an empty source are skipped, so you can fill this in over time.
 *
 * Run:   php artisan db:seed --class=DrinkImageSeeder          (locally, to preview)
 *        php artisan db:seed --class=DrinkImageSeeder --force  (on prod, hosts to R2)
 *
 * Re-runnable: re-seeding overwrites with whatever's in the map, so updating a URL updates the image.
 * The key is the drink SLUG (see `php artisan tinker` → Drink::pluck('slug')).
 */
class DrinkImageSeeder extends Seeder
{
    /** slug => local file path or direct image URL (CC0: Pexels / Pixabay / Openverse). */
    private array $images = [
        'old-fashioned' => '',
        'margarita'     => '',
        'whiskey-sour'  => '',
        'daiquiri'      => '',
        'negroni'       => '',
        'manhattan'     => '',
        'mojito'        => '',
        'martini'       => '',
        'moscow-mule'   => '',
        'tom-collins'   => '',
        // add more as you gather them…
    ];

    public function run(): void
    {
        $set = 0;
        $skipped = 0;

        foreach ($this->images as $slug => $source) {
            if (trim((string) $source) === '') {
                $skipped++;
                continue;
            }

            $code = Artisan::call('drinks:image', ['drink' => $slug, 'source' => $source]);
            $this->command?->getOutput()->write(trim(Artisan::output()));

            $code === 0 ? $set++ : null;
        }

        $this->command?->info("DrinkImageSeeder: {$set} set, {$skipped} skipped (no source yet).");
    }
}
