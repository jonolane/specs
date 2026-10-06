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
    // Just the number, e.g. "0.75", "4", or "" when there's no amount.
    public function getAmountNumberAttribute(): string
    {
        if ($this->amount === null) {
            return '';
        }

        return rtrim(rtrim(number_format((float) $this->amount, 3, '.', ''), '0'), '.');
    }

    // Just the unit label, pluralized to the amount, e.g. "oz", "dashes", "barspoons".
    public function getUnitLabelAttribute(): string
    {
        if ($this->unit === null) {
            return '';
        }

        $label = self::UNIT_LABELS[$this->unit] ?? $this->unit;

        if ((float) $this->amount != 1.0 && in_array($this->unit, ['dash', 'bsp', 'part'], true)) {
            $label = $label === 'dash' ? 'dashes' : $label.'s';
        }

        return $label;
    }

    // "2 oz", "4 dashes" — the number and unit as one string.
    public function getFormattedAmountAttribute(): string
    {
        return trim($this->amount_number.' '.$this->unit_label);
    }

    // What to show as the ingredient's name: the specific bottle if named, else the spirit type.
    public function getDisplayNameAttribute(): string
    {
        return $this->bottle ?: ($this->spirit_type ?? '');
    }
}
