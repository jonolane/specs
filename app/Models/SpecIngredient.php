<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SpecIngredient extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'spec_id',
        'amount',
        'unit',
        'spirit_type',
        'bottle',
        'is_custom',
        'position',
    ];

    protected $casts = [
        'amount'    => 'float',
        'is_custom' => 'boolean',
    ];

    // Short unit code => display label (singular).
    protected const UNIT_LABELS = [
        'oz'   => 'oz',
        'dash' => 'dash',
        'bsp'  => 'barspoon',
        'tsp'  => 'tsp',
        'part' => 'part',
    ];

    public function spec() {
        return $this->belongsTo(Spec::class);
    }

    // "2 oz", "2 dashes", "1 barspoon" — ready to print in views.
    public function getFormattedAmountAttribute(): string
    {
        if ($this->amount === null || $this->unit === null) {
            return '';
        }

        $num = rtrim(rtrim(number_format((float) $this->amount, 3, '.', ''), '0'), '.');
        $label = self::UNIT_LABELS[$this->unit] ?? $this->unit;

        // Pluralize spelled-out units when the amount isn't exactly 1.
        if ((float) $this->amount != 1.0 && in_array($this->unit, ['dash', 'bsp', 'part'], true)) {
            $label = $label === 'dash' ? 'dashes' : $label.'s';
        }

        return trim($num.' '.$label);
    }

    // What to show as the ingredient's name: the specific bottle if named, else the spirit type.
    public function getDisplayNameAttribute(): string
    {
        return $this->bottle ?: ($this->spirit_type ?? '');
    }
}
