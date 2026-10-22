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
        'ingredient_id',
        'bottle_id',
        'is_custom',
        'position',
    ];

    protected $casts = [
        'amount'    => 'float',
        'is_custom' => 'boolean',
    ];

    public function ingredient() {
        return $this->belongsTo(Ingredient::class);
    }

    public function bottleRef() {
        return $this->belongsTo(Bottle::class, 'bottle_id');
    }

    // Short unit code => display label (singular).
    protected const UNIT_LABELS = [
        'oz'    => 'oz',
        'ml'    => 'ml',
        'dash'  => 'dash',
        'drop'  => 'drop',
        'bsp'   => 'barspoon',
        'tsp'   => 'tsp',
        'part'  => 'part',
        'whole' => '',       // count — renders the number alone ("1 Egg White")
        'top'   => 'Top',    // "top with" — no numeric amount
    ];

    // Units that read nicely as fractions (¼, ⅓, ½). Others stay decimal/integer.
    protected const FRACTION_UNITS = ['oz', 'tsp', 'bsp', 'part'];

    // Units that pluralize when the amount isn't 1.
    protected const PLURAL_UNITS = ['dash', 'drop', 'bsp', 'part'];

    public function spec() {
        return $this->belongsTo(Spec::class);
    }

    // "2 oz", "2 dashes", "1 barspoon" — ready to print in views.
    // Common decimal → fraction glyph (matches the create form's scrubber).
    protected const FRACTIONS = [
        '0.125' => '⅛', '0.25' => '¼', '0.333' => '⅓', '0.375' => '⅜', '0.5' => '½',
        '0.625' => '⅝', '0.667' => '⅔', '0.75' => '¾', '0.875' => '⅞',
    ];

    // The amount as a fraction for volume units ("⅓", "1½"); plain number for
    // ml/dash/drop/count; empty for "top" (which has no amount).
    public function getAmountNumberAttribute(): string
    {
        if ($this->amount === null || $this->unit === 'top') {
            return '';
        }

        $v = (float) $this->amount;

        if (in_array($this->unit, self::FRACTION_UNITS, true)) {
            $whole = (int) floor($v + 1e-9);
            $frac = round($v - $whole, 3);
            foreach (self::FRACTIONS as $dec => $glyph) {
                if (abs($frac - (float) $dec) < 0.005) {
                    return ($whole > 0 ? $whole : '').$glyph;
                }
            }
            if (abs($frac) < 0.005) {
                return (string) $whole;
            }
        }

        return rtrim(rtrim(number_format($v, 3, '.', ''), '0'), '.');
    }

    // Just the unit label, pluralized to the amount, e.g. "oz", "dashes", "barspoons".
    public function getUnitLabelAttribute(): string
    {
        if ($this->unit === null) {
            return '';
        }

        $label = self::UNIT_LABELS[$this->unit] ?? $this->unit;

        if ((float) $this->amount != 1.0 && in_array($this->unit, self::PLURAL_UNITS, true)) {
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
