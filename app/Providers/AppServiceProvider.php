<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Baseline password policy for new signups / resets: at least 8 chars, a letter and a number.
        // Only applies when a password is set/changed — existing accounts keep logging in unaffected.
        Password::defaults(fn () => Password::min(8)->letters()->numbers());
    }
}
