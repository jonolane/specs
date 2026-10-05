<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Spec extends Model
{
    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'category',
        'glass',
        'base_spirit',
        'method',
        'garnish',
        'notes',
        'is_public',
    ];

    protected $casts = [
        'is_public' => 'boolean',
    ];

    public function user() {
        return $this->belongsTo(User::class);
    }

    public function ingredients() {
        return $this->hasMany(SpecIngredient::class)->orderBy('position');
    }

    // Users who have saved this spec to their shelf.
    public function savers() {
        return $this->belongsToMany(User::class, 'spec_saves')->withTimestamps();
    }
}
