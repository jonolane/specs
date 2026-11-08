<?php

namespace App\Console\Commands;

use App\Models\Spec;
use App\Services\ImageProcessor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Backfill: normalize photos that were uploaded BEFORE resize-on-upload existed (downscale + EXIF-orient
 * + re-encode as JPEG). Only touches hosted spec uploads; skips images already within the size cap.
 *
 *   php artisan specs:resize-images            # process oversized/non-JPEG uploads in place
 *   php artisan specs:resize-images --dry-run  # just report what would change
 */
class ResizeSpecImages extends Command
{
    protected $signature = 'specs:resize-images {--dry-run : Report what would change without writing}';

    protected $description = 'Downscale + re-encode existing spec photo uploads that predate resize-on-upload';

    public function handle(): int
    {
        $disk = Storage::disk(config('specs.avatar_disk', 'public'));
        $dry = $this->option('dry-run');
        $done = 0;
        $skipped = 0;

        $specs = Spec::whereNotNull('image_path')->get(['id', 'image_path']);
        $this->info($specs->count().' spec(s) with an image. '.($dry ? '(dry run)' : ''));

        foreach ($specs as $spec) {
            $path = $spec->image_path;
            if (str_starts_with($path, 'http') || ! $disk->exists($path)) {
                $skipped++;
                continue; // external URL or missing file — leave it
            }

            $bytes = $disk->get($path);
            if (! ImageProcessor::needsWork($bytes)) {
                $skipped++;
                continue;
            }

            $before = strlen($bytes);
            if ($dry) {
                $this->line("would resize #{$spec->id}  ({$this->kb($before)})  {$path}");
                $done++;
                continue;
            }

            // Give the processor a temp file so it can read EXIF orientation (phone photos) from old uploads too.
            $tmp = tempnam(sys_get_temp_dir(), 'spec');
            file_put_contents($tmp, $bytes);
            $out = ImageProcessor::process($bytes, $tmp);
            @unlink($tmp);
            if ($out === null) {
                $skipped++;
                continue;
            }

            $newPath = 'spec-images/'.$spec->id.'/'.Str::random(12).'.jpg';
            $disk->put($newPath, $out);
            // normal save() bumps updated_at so the share card (cache-keyed by updated_at) re-cuts with the resized image
            $spec->image_path = $newPath;
            $spec->save();
            if ($path !== $newPath) {
                $disk->delete($path);
            }

            $this->line("resized #{$spec->id}  {$this->kb($before)} → {$this->kb(strlen($out))}");
            $done++;
        }

        $this->info(($dry ? 'Would process' : 'Processed').": {$done}, skipped: {$skipped}.");

        return self::SUCCESS;
    }

    private function kb(int $bytes): string
    {
        return number_format($bytes / 1024).'KB';
    }
}
