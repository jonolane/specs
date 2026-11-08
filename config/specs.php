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

    /*
    | proprietary_ingredients — single-maker products where the name IS the product
    | (there's no separate "brand" to pick). The spec form disables the Bottle field
    | when one of these is the ingredient, and promotes it out of the Bottle field if
    | someone enters it there. The `specs:normalize-bottles` command uses this same
    | list to tidy any existing rows. Spelling variants are included so DB matching is
    | forgiving. This is the single source of truth — the form reads it via config.
    */
    'proprietary_ingredients' => [
        'Campari', 'Aperol', 'Cynar', 'Fernet-Branca', 'Fernet Branca',
        'Averna', 'Amaro Averna', 'Amaro Nonino', 'Nonino', 'Amaro Montenegro',
        'Montenegro', 'Suze', 'Galliano', 'Green Chartreuse', 'Yellow Chartreuse',
        'Chartreuse', 'Bénédictine', 'Benedictine', 'Drambuie', 'St-Germain',
        'St Germain', 'Lillet Blanc', 'Cocchi Americano',
    ],

    /*
    | avatar_disk — the filesystem disk user-uploaded avatars are stored on. 'public' works locally
    | (run `php artisan storage:link`). In production set AVATAR_DISK=r2 with the R2_* env vars (see
    | the 'r2' disk in config/filesystems.php), since Laravel Cloud's local disk is ephemeral.
    */
    'avatar_disk' => env('AVATAR_DISK', 'public'),

    /*
    | admin_emails — accounts that get the `is_admin` flag (and the admin-only tools, e.g. the
    | ingredient-review page). AdminSeeder reads this list and flips the flag; the gate itself only
    | checks `users.is_admin`, never the email at request time. Comma-separate for more than one.
    */
    'admin_emails' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('SPECS_ADMIN_EMAILS', 'lane7520@gmail.com'))
    ))),

    /*
    | house_username — the official "Specs" house account that seeds the classics (ClassicsSeeder).
    | Admins may edit/delete its specs (Spec::canBeManagedBy) so the curated content is manageable
    | without logging in as the account. Admins CANNOT edit real users' specs — only the house account's.
    */
    'house_username' => env('SPECS_HOUSE_USERNAME', 'specs'),

];
