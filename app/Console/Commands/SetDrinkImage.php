<?php

namespace App\Console\Commands;

use App\Models\Drink;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Attach the canonical image to a drink — the fallback every spec of that drink inherits.
 *
 *   php artisan drinks:image "old-fashioned" ./art/old-fashioned.jpg      # host a local file on the disk
 *   php artisan drinks:image "old-fashioned" https://host/img.jpg          # download + host on the disk
 *   php artisan drinks:image "old-fashioned" https://host/img.jpg --hotlink  # store the URL as-is (no copy)
 *   php artisan drinks:image "old-fashioned" --clear                       # remove the image
 */
class SetDrinkImage extends Command
{
    protected $signature = 'drinks:image
        {drink : Drink slug, id, or name}
        {source? : Local file path or URL (omit with --clear)}
        {--hotlink : Store the URL directly instead of downloading it}
        {--clear : Remove the drink'."'".'s image}';

    protected $description = 'Set (or clear) the canonical image for a drink';

    public function handle(): int
    {
        $drink = $this->resolveDrink($this->argument('drink'));
        if (! $drink) {
            $this->error('Drink not found: '.$this->argument('drink'));
            return self::FAILURE;
        }

        $disk = config('specs.avatar_disk', 'public');

        // Remove the current hosted file (never a remote hot-linked URL).
        $deleteHosted = function () use ($drink, $disk) {
            if ($drink->image_path && ! str_starts_with($drink->image_path, 'http')) {
                Storage::disk($disk)->delete($drink->image_path);
            }
        };

        if ($this->option('clear')) {
            $deleteHosted();
            $drink->update(['image_path' => null]);
            $this->info("Cleared image for “{$drink->name}”.");
            return self::SUCCESS;
        }

        $source = $this->argument('source');
        if (! $source) {
            $this->error('Provide a source (file path or URL), or pass --clear.');
            return self::FAILURE;
        }

        $isUrl = Str::startsWith($source, ['http://', 'https://']);

        if ($this->option('hotlink')) {
            if (! $isUrl) {
                $this->error('--hotlink needs a URL.');
                return self::FAILURE;
            }
            $deleteHosted();
            $drink->update(['image_path' => $source]);
            $this->info("Hot-linked image for “{$drink->name}”.");
            return self::SUCCESS;
        }

        // Download / read the bytes.
        try {
            if ($isUrl) {
                $res = Http::timeout(20)->get($source);
                abort_unless($res->successful(), 422, 'HTTP '.$res->status());
                $bytes = $res->body();
                $ext = $this->extFor($source, $res->header('Content-Type'));
            } else {
                abort_unless(is_file($source), 404, 'file not found');
                $bytes = file_get_contents($source);
                $ext = $this->extFor($source, null);
            }
        } catch (\Throwable $e) {
            $this->error('Could not read source: '.$e->getMessage());
            return self::FAILURE;
        }

        $deleteHosted();
        $path = 'drink-images/'.$drink->id.'.'.$ext;
        Storage::disk($disk)->put($path, $bytes);
        $drink->update(['image_path' => $path]);

        $this->info("Set image for “{$drink->name}” → {$path}");
        $this->line('URL: '.$drink->fresh()->imageUrl());
        return self::SUCCESS;
    }

    private function resolveDrink(string $key): ?Drink
    {
        return Drink::where('slug', $key)->first()
            ?? (ctype_digit($key) ? Drink::find((int) $key) : null)
            ?? Drink::whereRaw('lower(name) = ?', [Str::lower(trim($key))])->first()
            ?? Drink::where('match_key', Str::lower(trim($key)))->first();
    }

    private function extFor(string $source, ?string $contentType): string
    {
        $map = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if ($contentType && isset($map[Str::of($contentType)->before(';')->trim()->value()])) {
            return $map[Str::of($contentType)->before(';')->trim()->value()];
        }
        $ext = Str::lower(pathinfo(parse_url($source, PHP_URL_PATH) ?: $source, PATHINFO_EXTENSION));
        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif']) ? ($ext === 'jpeg' ? 'jpg' : $ext) : 'jpg';
    }
}
