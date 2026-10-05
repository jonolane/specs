<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Drink extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'match_key',
        'aliases',
        'category',
        'specs_count',
    ];

    protected $casts = [
        'aliases' => 'array',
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

    // Recompute the denormalized public-spec count (and tidy up empties).
    public function recountSpecs(): void
    {
        $this->specs_count = $this->publicSpecs()->count();
        $this->save();
    }
}
