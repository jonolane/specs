<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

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
