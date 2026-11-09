<?php

namespace App\Models;

use App\Models\Concerns\HasStoredImage;
use Illuminate\Database\Eloquent\Model;

class Drink extends Model
{
    use HasStoredImage;

    protected $fillable = [
        'name',
        'slug',
        'match_key',
        'aliases',
        'category',
        'image_path',
        'tags',
        'specs_count',
    ];

    protected $casts = [
        'aliases' => 'array',
        'tags'    => 'array',
    ];

    // Pretty URLs: /drinks/old-fashioned
    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function specs()
    {
        return $this->hasMany(Spec::class);
    }

    public function publicSpecs()
    {
        return $this->specs()->where('is_public', true);
    }

    // The most-saved public version — powers the grouped Library card's byline.
    public function topSpec()
    {
        return $this->hasOne(Spec::class)
            ->where('is_public', true)
            ->orderByDesc('saves_count')
            ->latest();
    }

    // The most-saved public version that actually has its OWN photo — searching down the save ranking.
    // Powers the Library card image; individual specs never borrow another version's photo.
    public function topImageSpec()
    {
        return $this->hasOne(Spec::class)
            ->where('is_public', true)
            ->whereNotNull('image_path')
            ->orderByDesc('saves_count')
            ->latest();
    }

    /** Library card image: the top-saved version that has a photo (the spec is the source of truth),
     *  else a drink-level image as a fallback for drinks no one has photographed. */
    public function displayImageUrl(): ?string
    {
        return $this->topImageSpec?->imageUrl() ?? $this->imageUrl();
    }

    // Recompute the denormalized public-spec count (and tidy up empties).
    public function recountSpecs(): void
    {
        $this->specs_count = $this->publicSpecs()->count();
        $this->save();
    }

    // Drink-level tags = the union of its public specs' tags, most-common first.
    public function recomputeTags(): void
    {
        $counts = [];
        foreach ($this->publicSpecs()->get(['id', 'tags']) as $spec) {
            foreach ((array) $spec->tags as $t) {
                $counts[$t] = ($counts[$t] ?? 0) + 1;
            }
        }
        arsort($counts);

        $this->tags = array_slice(array_keys($counts), 0, 6);
        $this->save();
    }
}
