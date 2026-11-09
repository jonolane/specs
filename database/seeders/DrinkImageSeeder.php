<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Default CC0 photos for the seeded classics, keyed by drink slug. The photo is attached to the SPEC
 * (the source of truth): for a classic, the @specs house version gets it, so it shows on the feed,
 * the spec page AND the Library. A drink with no house version falls back to a drink-level image used
 * only for the Library card. Every image is downsized/re-encoded on download so cards load fast.
 *
 * Run:   php artisan db:seed --class=DrinkImageSeeder          (locally, to preview)
 *        php artisan db:seed --class=DrinkImageSeeder --force  (on prod, hosts to R2)
 *
 * Re-runnable: re-seeding overwrites with whatever's in the map. The key is the drink SLUG.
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
        // ── @specs house classics (ClassicsSeeder) — famous drinks with plenty of CC0 photos ──
        'old-fashioned'     => 'https://images.pexels.com/photos/29707925/pexels-photo-29707925.jpeg',   // rocks, amber, large cube, orange peel
        'margarita'         => 'https://images.pexels.com/photos/27626491/pexels-photo-27626491.jpeg',   // coupe, pale, lime + salt rim
        'negroni'           => 'https://images.pexels.com/photos/27851286/pexels-photo-27851286.jpeg',   // rocks, red, orange peel
        'daiquiri'          => 'https://images.pexels.com/photos/16444398/pexels-photo-16444398.jpeg',   // coupe, pale, lime
        'whiskey-sour'      => 'https://images.pexels.com/photos/4946725/pexels-photo-4946725.jpeg',   // coupe, amber, foam, cherry
        'manhattan'         => 'https://images.pexels.com/photos/27067945/pexels-photo-27067945.jpeg',   // coupe, reddish-brown, cherry
        'mojito'            => 'https://images.pexels.com/photos/27367751/pexels-photo-27367751.jpeg',   // highball, mint, lime, tall
        'martini'           => 'https://images.pexels.com/photos/24441749/pexels-photo-24441749.jpeg',   // martini glass, clear, olive/twist
        'moscow-mule'       => 'https://images.unsplash.com/photo-1633152685816-8cd4a7443c84?q=80&w=880&auto=format&fit=crop&ixlib=rb-4.1.0&ixid=NHwxMjA3fDA%3D',   // mug/highball, lime, ginger
        'tom-collins'       => 'https://images.pexels.com/photos/225236/pexels-photo-225236.jpeg',   // tall highball, clear, lemon
        'aperol-spritz'     => 'https://images.pexels.com/photos/28617334/pexels-photo-28617334.jpeg',   // wine glass, bright orange, bubbly
        'gimlet'            => 'https://images.pexels.com/photos/16444387/pexels-photo-16444387.jpeg',   // coupe, pale, lime

        // ── Other recognizable drinks already in your catalog ──
        'southside'         => 'https://images.pexels.com/photos/17373047/pexels-photo-17373047.jpeg',   // coupe, gin sour with mint
        'red-hook'          => 'https://images.pexels.com/photos/10594266/pexels-photo-10594266.jpeg',   // coupe, reddish-brown stirred (Manhattan family)
        'vieux-carre'       => 'https://images.pexels.com/photos/31631269/pexels-photo-31631269.jpeg',   // rocks, amber whiskey cocktail
        'gin-basil-smash'   => 'https://images.pexels.com/photos/31702844/pexels-photo-31702844.jpeg',   // rocks, vivid green (very recognizable)
        'boulevardier-sour' => '',   // coupe, deep red-brown
        'french-manhattan'  => 'https://images.pexels.com/photos/20351624/pexels-photo-20351624.jpeg',   // coupe, brown stirred (Manhattan-like)

        // ── Originals — no stock photo of the exact drink; leave for the creators' own uploads ──
        // 'in-cold-blood'        => '',
        // 'guion'                => '',
        // 'desk-job'             => '',
        // 'teton-tanya'          => '',
        // 'witching-hour-martini'=> '',
        // 'italian-buck'         => '',
    ];

    public function run(): void
    {
        $disk = \Illuminate\Support\Facades\Storage::disk(config('specs.avatar_disk', 'public'));
        $house = \App\Models\User::where('username', config('specs.house_username'))->first();
        $set = 0;
        $skipped = 0;

        foreach ($this->images as $slug => $source) {
            if (trim((string) $source) === '') {
                $skipped++;
                continue;
            }

            $drink = \App\Models\Drink::where('slug', $slug)->first();
            if (! $drink) {
                $this->command?->warn("skip (no drink): {$slug}");
                $skipped++;
                continue;
            }

            // Download, then normalize (resize to the cap + EXIF-orient + re-encode JPEG) so cards load fast.
            $bytes = $this->fetch($source);
            if (! $bytes) {
                $this->command?->warn("skip (download failed): {$slug}");
                $skipped++;
                continue;
            }
            $tmp = tempnam(sys_get_temp_dir(), 'dis');
            file_put_contents($tmp, $bytes);
            $out = \App\Services\ImageProcessor::process($bytes, $tmp);
            @unlink($tmp);
            if (! $out) {
                $this->command?->warn("skip (bad image): {$slug}");
                $skipped++;
                continue;
            }

            // The photo belongs on the SPEC (the source of truth) so it shows on the feed, spec page AND
            // the Library. Attach it to the @specs house version if there is one; otherwise to the drink's
            // top version — but ONLY if we own that version (the house account or an admin), never a
            // regular user's recipe. If the top version is someone else's, fall back to a drink-level image
            // used only for the Library card.
            $target = $house ? $drink->specs()->where('user_id', $house->id)->first() : null;
            if (! $target) {
                $cand = $drink->publicSpecs()->with('user')->orderByDesc('saves_count')->latest()->first();
                if ($cand && ($cand->user_id === $house?->id || $cand->user?->is_admin)) {
                    $target = $cand;
                }
            }

            if ($target) {
                $this->deleteIfHosted($disk, $target->image_path);
                $path = 'spec-images/'.$target->id.'/'.Str::random(12).'.jpg';
                $disk->put($path, $out);
                $target->update(['image_path' => $path]);
                // drop any stale drink-level image now that the spec is the source
                $this->deleteIfHosted($disk, $drink->image_path);
                if ($drink->image_path) {
                    $drink->update(['image_path' => null]);
                }
                $this->command?->line("spec photo  → {$slug} (@".($target->user->username ?? '?').')');
            } else {
                $this->deleteIfHosted($disk, $drink->image_path);
                $path = 'drink-images/'.$drink->id.'.jpg';
                $disk->put($path, $out);
                $drink->update(['image_path' => $path]);
                $this->command?->line("drink photo → {$slug} (regular user's or no version; Library fallback)");
            }
            $set++;
        }

        $this->command?->info("DrinkImageSeeder: {$set} set, {$skipped} skipped.");
    }

    /** Fetch image bytes; a browser-ish UA keeps CDNs (Pexels/Unsplash) from 403-ing a bare request. */
    private function fetch(string $url): ?string
    {
        try {
            $res = \Illuminate\Support\Facades\Http::timeout(25)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (SpecsBot)'])
                ->get($this->sizedUrl($url));

            return $res->successful() ? $res->body() : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /** Ask Pexels for a ~1600px render instead of the full 25MP original (smaller download + no GD OOM). */
    private function sizedUrl(string $url): string
    {
        if (str_contains($url, 'images.pexels.com') && ! str_contains($url, 'w=')) {
            return $url.(str_contains($url, '?') ? '&' : '?').'auto=compress&cs=tinysrgb&w=1600';
        }

        return $url;
    }

    private function deleteIfHosted($disk, ?string $path): void
    {
        if ($path && ! str_starts_with($path, 'http')) {
            $disk->delete($path);
        }
    }
}
