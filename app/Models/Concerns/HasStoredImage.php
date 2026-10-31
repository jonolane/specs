<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\Storage;

/**
 * Resolves a model's `image_path` to a displayable URL. The stored value may be either:
 *   - an absolute URL (e.g. an externally-hosted drink image) → returned as-is, or
 *   - a path on the upload disk (config('specs.avatar_disk')) → resolved to its public URL.
 * This lets drink images be either hot-linked or hosted on R2, and keeps spec uploads consistent.
 */
trait HasStoredImage
{
    public function imageUrl(): ?string
    {
        $path = $this->image_path;

        if (empty($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        return Storage::disk(config('specs.avatar_disk', 'public'))->url($path);
    }

    public function hasImage(): bool
    {
        return ! empty($this->image_path);
    }
}
