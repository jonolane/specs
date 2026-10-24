<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bottle extends Model
{
    protected $fillable = ['name', 'key', 'ingredient_id', 'verified', 'created_by_user_id'];

    protected $casts = [
        'verified' => 'boolean',
    ];

    public function ingredient()
    {
        return $this->belongsTo(Ingredient::class);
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
