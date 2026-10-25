<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class AppLayout extends Component
{
    /**
     * @param  string|null  $title           Per-page <title> / preview title (falls back to the site default).
     * @param  string|null  $seoDescription  Per-page meta/OG description (falls back to the site default).
     * @param  string|null  $ogImageUrl      Per-page og:image (e.g. a spec's share card); falls back to og.png.
     */
    public function __construct(
        public ?string $title = null,
        public ?string $seoDescription = null,
        public ?string $ogImageUrl = null,
    ) {}

    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.app');
    }
}
