<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'is_guest',
        'bio',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_guest' => 'boolean',
            'is_admin' => 'boolean',
        ];
    }

    // is_admin is intentionally NOT fillable — it's granted by AdminSeeder, never by user input.

    /**
     * Public @handle is always stored lowercase so uniqueness is case-insensitive.
     */
    public function setUsernameAttribute($value): void
    {
        $this->attributes['username'] = $value !== null ? strtolower(trim($value)) : null;
    }

    /**
     * Build a unique @handle. Derives from $base (a name or email local-part); when there's
     * nothing usable (OAuth without a name, guests) it falls back to a playful bar-themed word.
     * Collisions get a numeric suffix, then a short random one as a last resort.
     */
    public static function generateUniqueUsername(?string $base = null): string
    {
        $slug = strtolower(Str::ascii((string) $base));
        $slug = preg_replace('/[^a-z0-9]+/', '', $slug);
        $slug = substr($slug, 0, 20);

        if ($slug === '' || $slug === null) {
            $words = ['barkeep', 'nightcap', 'mixologist', 'shaker', 'bitters', 'garnish',
                      'tonic', 'coupe', 'muddler', 'barfly', 'spritz', 'nightowl', 'lastcall', 'aperitif'];
            $slug = $words[array_rand($words)];
        }

        $candidate = $slug;
        $n = 1;
        while (static::where('username', $candidate)->exists()) {
            $n++;
            $candidate = $n <= 50 ? $slug . $n : $slug . strtolower(Str::random(4));
        }

        return $candidate;
    }

    public function games() {
        return $this->hasMany(UserGame::class);
    }

    public function specs() {
        return $this->hasMany(Spec::class);
    }

    // Specs this user has saved to their shelf.
    public function savedSpecs() {
        return $this->belongsToMany(Spec::class, 'spec_saves')->withTimestamps();
    }

    // --- Social graph (Phase 1) -------------------------------------------------
    // Follows are asymmetric. A mutual pair (I follow you AND you follow me) is "Friends".

    // Users this user follows.
    public function following() {
        return $this->belongsToMany(User::class, 'follows', 'follower_id', 'following_id')->withTimestamps();
    }

    // Users who follow this user.
    public function followers() {
        return $this->belongsToMany(User::class, 'follows', 'following_id', 'follower_id')->withTimestamps();
    }

    public function isFollowing(User $user): bool {
        return $this->following()->whereKey($user->id)->exists();
    }

    public function isFollowedBy(User $user): bool {
        return $this->followers()->whereKey($user->id)->exists();
    }

    // Mutual follow.
    public function isFriendsWith(User $user): bool {
        return $this->isFollowing($user) && $this->isFollowedBy($user);
    }

    // --- Sent specs (Phase 2) ---------------------------------------------------
    // Specs sent TO this user (their "Sent to you" inbox).
    public function receivedSends() {
        return $this->hasMany(SpecSend::class, 'recipient_id');
    }

    // Specs this user has sent to others.
    public function sentSends() {
        return $this->hasMany(SpecSend::class, 'sender_id');
    }
}
