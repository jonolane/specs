<?php

namespace App\Models;

use App\Models\Concerns\HasStoredImage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Spec extends Model
{
    use HasStoredImage;

    protected $fillable = [
        'user_id',
        'drink_id',
        'title',
        'slug',
        'category',
        'glass',
        'image_path',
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

    /** Who may edit/delete this spec: its owner, or an admin for the official house account's specs
     *  (so curated content is manageable). Admins have no edit rights over real users' specs. */
    public function canBeManagedBy(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        if ($this->user_id === $user->id) {
            return true;
        }

        return $user->is_admin && optional($this->user)->username === config('specs.house_username');
    }


    public function ingredients() {
        return $this->hasMany(SpecIngredient::class)->orderBy('position');
    }

    // Users who have saved this spec to their shelf.
    public function savers() {
        return $this->belongsToMany(User::class, 'spec_saves')->withTimestamps();
    }
}
