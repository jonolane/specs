@props(['glass' => '', 'size' => 16])
@php
    $g = strtolower(trim($glass ?? ''));

    // Line-art glassware, matched to the spec's glass type.
    $shapes = [
        // stemmed V bowl — martini / Nick & Nora / cocktail
        'martini'  => '<path d="M5 4h14l-7 8-7-8z"/><path d="M12 12v6"/><path d="M8 20h8"/>',
        // shallow rounded bowl on a stem — coupe
        'coupe'    => '<path d="M6 4h12a6 6 0 0 1-12 0z"/><path d="M12 10v8"/><path d="M8 20h8"/>',
        // short tapered tumbler — rocks / old fashioned
        'rocks'    => '<path d="M7 5h10l-1 13a1 1 0 0 1-1 1H9a1 1 0 0 1-1-1L7 5z"/>',
        // tall glass — highball / collins
        'highball' => '<path d="M8 3h8l-1 17a1 1 0 0 1-1 1h-4a1 1 0 0 1-1-1L8 3z"/>',
        // wide bowl on a stem — wine / spritz
        'wine'     => '<path d="M7 4h10v3a5 5 0 0 1-10 0V4z"/><path d="M12 12v6"/><path d="M8 20h8"/>',
        // neutral tumbler + a small sparkle — "any glass" / unspecified
        'any'      => '<path d="M7 8h10l-1 10a1 1 0 0 1-1 1H9a1 1 0 0 1-1-1L7 8z"/><path d="M6 8h12"/><path d="M17 3l.5 1.4 1.4.5-1.4.5L17 7l-.5-1.6L15 5l1.5-.6z"/>',
    ];

    // Unspecified / "Any Glass" → the neutral icon (don't assume a coupe).
    $key = 'any';
    if (str_contains($g, 'rocks') || str_contains($g, 'old fashioned') || str_contains($g, 'tumbler')) {
        $key = 'rocks';
    } elseif (str_contains($g, 'highball') || str_contains($g, 'collins') || str_contains($g, 'tall')) {
        $key = 'highball';
    } elseif (str_contains($g, 'wine') || str_contains($g, 'spritz') || str_contains($g, 'flute')) {
        $key = 'wine';
    } elseif (str_contains($g, 'nick') || str_contains($g, 'nora') || str_contains($g, 'martini') || str_contains($g, 'cocktail')) {
        $key = 'martini';
    } elseif (str_contains($g, 'coupe')) {
        $key = 'coupe';
    }
@endphp
<svg width="{{ $size }}" height="{{ $size }}" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" {{ $attributes }}>{!! $shapes[$key] !!}</svg>
