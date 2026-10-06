<?php

namespace App\Support;

use App\Models\Spec;

/**
 * Derives essence/style tags for a spec from its own data — ingredients, units,
 * method, glass — with a curated override for well-known drinks. Tags are the
 * "vibe" axis (Sour, Boozy, Spritz, Bitter…); the spirit axis already comes from
 * the ingredients / base_spirit, so spirit families are intentionally NOT tags.
 *
 * Deterministic and free: runs on save. Can emit several tags (capped), or none.
 */
class SpecTagger
{
    protected const MAX_TAGS = 4;

    // Known drinks → canonical tags the rules can't reliably infer (e.g. "Classic").
    // Keyed by DrinkMatcher::normalize() of the name.
    protected const CURATED = [
        'old fashioned'   => ['Classic', 'Boozy'],
        'negroni'         => ['Classic', 'Bitter'],
        'manhattan'       => ['Classic', 'Boozy'],
        'martini'         => ['Classic', 'Boozy'],
        'vieux carré'     => ['Classic', 'Boozy'],
        'vieux carre'     => ['Classic', 'Boozy'],
        'sazerac'         => ['Classic', 'Boozy'],
        'daiquiri'        => ['Classic', 'Sour'],
        'margarita'       => ['Sour'],
        'whiskey sour'    => ['Sour'],
        'sidecar'         => ['Classic', 'Sour'],
        'paper plane'     => ['Sour', 'Bitter'],
        'mojito'          => ['Refreshing', 'Highball'],
        'tom collins'     => ['Refreshing', 'Highball'],
        'espresso martini' => ['Coffee'],
        'aperol spritz'   => ['Spritz', 'Bitter'],
        'cosmopolitan'    => ['Sour'],
        'mai tai'         => ['Tropical'],
        'piña colada'     => ['Tropical', 'Dessert'],
        'pina colada'     => ['Tropical', 'Dessert'],
    ];

    protected const SPIRIT_WORDS = [
        'whiskey', 'whisky', 'bourbon', 'rye', 'scotch', 'gin', 'vodka', 'tequila', 'mezcal',
        'rum', 'cachaça', 'cachaca', 'cognac', 'brandy', 'pisco', 'aquavit', 'absinthe',
        'vermouth', 'campari', 'aperol', 'amaro', 'chartreuse', 'liqueur', 'curaçao', 'curacao',
        'triple sec', 'cointreau', 'sherry', 'port', 'wine', 'prosecco', 'champagne', 'sake',
    ];

    public function forSpec(Spec $spec): array
    {
        $spec->loadMissing('ingredients');

        $text = $spec->ingredients
            ->map(fn ($i) => strtolower(trim(($i->spirit_type ?? '').' '.($i->bottle ?? ''))))
            ->implode(' | ');
        $base = strtolower((string) $spec->base_spirit);
        $glass = strtolower((string) $spec->glass);
        $method = strtolower((string) $spec->method);

        $has = fn (string $kw) => str_contains($text, $kw);
        $hasAny = fn (array $kws) => collect($kws)->contains(fn ($k) => str_contains($text, $k));

        $hasCitrus = $hasAny(['lime juice', 'lemon juice', 'grapefruit juice', 'orange juice', 'yuzu']);
        $hasSweet  = $hasAny(['syrup', 'sugar', 'honey', 'grenadine', 'orgeat', 'agave nectar', 'falernum']);
        $hasEgg    = $has('egg');
        $hasSoda   = $hasAny(['soda', 'tonic', 'sparkling', 'prosecco', 'champagne', 'ginger beer', 'seltzer', 'club soda']);
        $bitter    = $hasAny(['campari', 'aperol', 'amaro', 'fernet', 'suze', 'cynar']);
        $coffee    = $hasAny(['coffee', 'espresso', 'kahlua', 'cold brew']);
        $dessert   = $hasAny(['cream', 'chocolate', 'vanilla', 'coconut cream', 'baileys', 'crème']);
        $tropical  = $has('rum') && $hasAny(['pineapple', 'orgeat', 'falernum', 'coconut', 'passion']);
        $tall      = in_array($glass, ['highball', 'collins'], true);

        $spiritful = collect(self::SPIRIT_WORDS)->contains(fn ($w) => str_contains($text, $w) || str_contains($base, $w));

        $tags = [];
        if (! $spiritful)                        $tags[] = 'Zero-proof';
        if ($hasCitrus && ($hasSweet || $hasEgg)) $tags[] = 'Sour';
        if ($bitter)                             $tags[] = 'Bitter';
        if ($coffee)                             $tags[] = 'Coffee';
        if ($dessert)                            $tags[] = 'Dessert';
        if ($tropical)                           $tags[] = 'Tropical';
        if ($hasSoda && ($bitter || $has('wine') || $has('prosecco'))) {
            $tags[] = 'Spritz';
        } elseif ($hasSoda || $tall) {
            $tags[] = 'Highball';
        }
        if ($hasCitrus && ($hasSoda || $tall))   $tags[] = 'Refreshing';
        if ($spiritful && ! $hasCitrus && ! $hasSoda) $tags[] = 'Boozy';

        // Curated tags take priority (prepended), then rule tags fill in.
        $key = app(DrinkMatcher::class)->normalize($spec->title);
        $curated = self::CURATED[$key] ?? [];

        return collect(array_merge($curated, $tags))
            ->unique()
            ->take(self::MAX_TAGS)
            ->values()
            ->all();
    }
}
