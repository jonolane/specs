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
    /**
     * slug => direct image URL (CC0: Pexels / Pixabay). Paste a URL to fill a slot; empty = skipped.
     * Keyed to YOUR real catalog. The "recognizable" group has real stock photos of that exact drink;
     * the "originals" have none — give them a representative glass-appropriate shot, or leave blank and
     * let the creator's own upload fill them.
     */
    private array $images = [
        // ── Recognizable classics — real stock photos of this drink exist ──
        'tom-collins'       => '',   // tall highball, clear, lemon
        'southside'         => '',   // coupe, gin sour with mint
        'red-hook'          => '',   // coupe, reddish-brown stirred (Manhattan family)
        'vieux-carre'       => '',   // rocks, amber whiskey cocktail
        'gin-basil-smash'   => '',   // rocks, vivid green (very recognizable)
        'boulevardier-sour' => '',   // coupe, deep red-brown
        'french-manhattan'  => '',   // coupe, brown stirred (Manhattan-like)

        // ── Originals — no stock photo of the exact drink; representative shot or leave for uploads ──
        // 'in-cold-blood'        => '',
        // 'guion'                => '',
        // 'desk-job'             => '',
        // 'teton-tanya'          => '',
        // 'witching-hour-martini'=> '',
        // 'italian-buck'         => '',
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
