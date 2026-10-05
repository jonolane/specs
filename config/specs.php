<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Drink grouping — user-visible switches
    |--------------------------------------------------------------------------
    |
    | Each of these can be flipped off (env or here) to revert a user-visible
    | layer without reverting code:
    |
    | grouped_library    — Library page + search return grouped "drink" cards
    |                      (one per canonical drink) instead of individual specs.
    | suggest_drink_link — The New Spec form shows the inline "group this with…"
    |                      helper under the Name field.
    |
    | The underlying drinks table + linking always run; these only govern the UI.
    |
    */

    'grouped_library' => (bool) env('SPECS_GROUPED_LIBRARY', true),

    'suggest_drink_link' => (bool) env('SPECS_SUGGEST_DRINK_LINK', true),

];
