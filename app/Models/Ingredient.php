<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ingredient extends Model
{
    protected $fillable = ['name', 'key', 'kind', 'is_proprietary', 'verified', 'created_by_user_id'];

    protected $casts = [
        'is_proprietary' => 'boolean',
        'verified' => 'boolean',
    ];

    public function bottles()
    {
        return $this->hasMany(Bottle::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /** Normalized lookup key: trimmed, whitespace-collapsed, lowercased. */
    public static function keyFor(string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/', ' ', trim($name)));
    }
}
