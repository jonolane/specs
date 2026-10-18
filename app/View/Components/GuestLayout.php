<?php

namespace App\View\Components;

use Illuminate\View\Component;
use Illuminate\View\View;

class GuestLayout extends Component
{
    /**
     * @param  string|null  $title           Per-page <title> / preview title (falls back to the site default).
     * @param  string|null  $seoDescription  Per-page meta/OG description (falls back to the site default).
     */
    public function __construct(
        public ?string $title = null,
        public ?string $seoDescription = null,
    ) {}

    /**
     * Get the view / contents that represents the component.
     */
    public function render(): View
    {
        return view('layouts.guest');
    }
}
