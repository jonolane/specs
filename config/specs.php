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

    /*
    | auto_tags — show the system-derived style tags (Sour, Boozy, Spritz…) on
    | specs and drink pages. Tags are always computed on save (cheap, additive);
    | this flag only governs whether they're displayed. Flip off to hide them.
    */
    'auto_tags' => (bool) env('SPECS_AUTO_TAGS', true),

    /*
    | show_category — whether the manual "Category" field exists and is shown.
    | OFF (default): the field is removed from the form and the auto Style tags
    | take its place on cards, the spec byline, and the Library filter. Flip ON
    | (SPECS_SHOW_CATEGORY=true) to restore the manual category everywhere.
    | The category DB column is kept either way, so this is fully reversible.
    */
    'show_category' => (bool) env('SPECS_SHOW_CATEGORY', false),

    /*
    | beta — while true, shows a "Beta" badge by the logo and a beta notice in the
    | top banner (in place of the "Specs for Mobile" banner, whose markup is kept
    | for later). Set SPECS_BETA=false to drop the beta chrome and bring the mobile
    | banner back.
    */
    'beta' => (bool) env('SPECS_BETA', true),

    /*
    | social — the social layer (Phase 1): public profiles, clickable @handles, and
    | following. The follow graph + data always run; this flag only gates the UI entry
    | points (handle links become plain text, the Follow button and completion card hide).
    | Set SPECS_SOCIAL=false as a kill-switch without a deploy.
    */
    'social' => (bool) env('SPECS_SOCIAL', true),

];
