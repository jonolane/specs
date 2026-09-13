<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpecIngredient extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'spec_id',
        'measure',
        'name',
        'position',
    ];

    public function spec() {
        return $this->belongsTo(Spec::class);
    }
}
