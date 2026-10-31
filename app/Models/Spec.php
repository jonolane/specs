<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Spec extends Model
{
    protected $fillable = [
        'user_id',
        'drink_id',
        'title',
        'slug',
        'category',
        'glass',
        'base_spirit',
        'tags',
        'method',
        'garnish',
        'notes',
        'is_public',
    ];

    protected static function booted(): void
    {
        // New specs get an unguessable share token up front.
        static::creating(function (Spec $spec) {
            if (empty($spec->share_token)) {
                $spec->share_token = static::freshShareToken();
            }
        });
    }

    /** The public share token, generated + persisted on first use for specs that predate the column. */
    public function ensureShareToken(): string
    {
        if (empty($this->share_token)) {
            $this->share_token = static::freshShareToken();
            $this->save();
        }

        return $this->share_token;
    }

    /**
     * Cache-busted URL for the share card. The `?v=` changes whenever the card changes (spec edit → new
     * updated_at, or a new SpecShareImage::VERSION), so browsers AND link scrapers refetch instead of
     * serving a stale cached image at the otherwise-identical /s/{token}/card.png URL.
     */
    public function shareCardUrl(): string
    {
        return route('share.card', $this->ensureShareToken())
            .'?v='.$this->updated_at->timestamp.'-'.\App\Services\SpecShareImage::VERSION;
    }

    private static function freshShareToken(): string
    {
        do {
            $token = Str::lower(Str::random(12));
        } while (static::where('share_token', $token)->exists());

        return $token;
    }

    protected $casts = [
        'is_public' => 'boolean',
        'tags'      => 'array',
    ];

    public function user() {
        return $this->belongsTo(User::class);
    }

    // The canonical drink this spec is a version of (nullable until linked).
    public function drink() {
        return $this->belongsTo(Drink::class);
    }

    public function ingredients() {
        return $this->hasMany(SpecIngredient::class)->orderBy('position');
    }

    // Users who have saved this spec to their shelf.
    public function savers() {
        return $this->belongsToMany(User::class, 'spec_saves')->withTimestamps();
    }
}
