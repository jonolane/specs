<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use App\Http\Controllers\Auth\OAuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\ThisOrThatController;
use App\Http\Controllers\Auth\GuestController;
use App\Http\Controllers\BracketsController;
use App\Http\Controllers\SpecController;
use App\Http\Controllers\DrinkController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ShelfController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\DiscoverController;
use App\Http\Controllers\IntentController;
use App\Http\Controllers\InviteController;
use App\Http\Controllers\Admin\IngredientReviewController;
use App\Http\Controllers\SpecShareController;

// Universal landing feed — public specs, readable by everyone (welcome gate retired).
Route::get('/', [HomeController::class, 'index'])->name('home');

// XML sitemap (public). URLs derive from APP_URL, so it needs no change on a domain switch.
Route::get('/sitemap.xml', [\App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');

// robots.txt served dynamically so the Sitemap: line always points at the live domain (APP_URL),
// with no manual edit on a domain switch. Replaces the old static public/robots.txt.
Route::get('/robots.txt', function () {
    $body = "User-agent: *\nDisallow:\n\nSitemap: ".route('sitemap')."\n";

    return response($body, 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
})->name('robots');

// Discover — find people (search + invite + suggestions). Public; following requires auth.
Route::get('/discover', [DiscoverController::class, 'index'])->name('discover');
Route::get('/discover/search', [DiscoverController::class, 'search'])->name('discover.search');

// My Shelf (auth) — saved + created specs.
Route::get('/shelf', [ShelfController::class, 'index'])
    ->middleware(['auth', 'verified'])->name('shelf');

// Specs — public browse (index/show); create/edit/delete require auth.
// NOTE: /specs/create must be declared before /specs/{spec} so it isn't captured as a slug.
Route::get('/specs', [SpecController::class, 'index'])->name('specs.index');

// Live autocomplete (JSON). Declared before /specs/{spec} so it isn't read as a slug.
Route::get('/specs/search', [SpecController::class, 'search'])->name('specs.search');

Route::get('/specs/create', [SpecController::class, 'create'])
    ->middleware(['auth', 'verified'])->name('specs.create');

Route::post('/specs', [SpecController::class, 'store'])
    ->middleware(['auth', 'verified'])->name('specs.store');

Route::get('/specs/{spec}', [SpecController::class, 'show'])->name('specs.show');

Route::get('/specs/{spec}/edit', [SpecController::class, 'edit'])
    ->middleware(['auth', 'verified'])->name('specs.edit');

Route::put('/specs/{spec}', [SpecController::class, 'update'])
    ->middleware(['auth', 'verified'])->name('specs.update');

// Inline "Add photo" shortcut (My Shelf). Owner/admin only. Replace/remove live on the edit form.
Route::post('/specs/{spec}/photo', [SpecController::class, 'uploadPhoto'])
    ->middleware(['auth', 'verified'])->name('specs.photo');

Route::delete('/specs/{spec}', [SpecController::class, 'destroy'])
    ->middleware(['auth', 'verified'])->name('specs.destroy');

Route::post('/specs/{spec}/save', [SpecController::class, 'toggleSave'])
    ->middleware(['auth', 'verified'])->name('specs.save');

// Social (Phase 2) — send a spec to people you follow.
Route::post('/specs/{spec}/send', [SpecController::class, 'send'])
    ->middleware(['auth', 'verified'])->name('specs.send');

// Drinks — canonical grouping. /drinks/match (JSON) before /drinks/{drink} slug.
// Public share links — login-free spec view + its generated card image (works for public & private specs).
Route::get('/s/{token}/card.png', [SpecShareController::class, 'card'])
    ->where('token', '[A-Za-z0-9]+')->name('share.card');
Route::get('/s/{token}', [SpecShareController::class, 'show'])
    ->where('token', '[A-Za-z0-9]+')->name('share.show');

Route::get('/drinks/match', [DrinkController::class, 'match'])->name('drinks.match');
Route::get('/drinks/{drink}', [DrinkController::class, 'show'])->name('drinks.show');

Route::post('/guest', [GuestController::class, 'store'])->name('guest.login');

// Social (Phase 3) — gated-action intent (guest taps Follow/Save → login → returns + performs it),
// and handle-based invite links (/join/@handle). Both public.
Route::get('/continue', [IntentController::class, 'start'])->name('continue');
Route::get('/join/{username}', [InviteController::class, 'show'])
    ->where('username', '[A-Za-z0-9_]+')->name('invite.show');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/games/create', [GameController::class, 'create'])
    ->middleware(['auth', 'verified'])
    ->name('games.create');

// This or that
Route::get('/games/this-or-that/create', [ThisOrThatController::class, 'create'])
    ->middleware(['auth', 'verified'])
    ->name('games.this-or-that.create');

Route::post('/games/this-or-that/store', [ThisOrThatController::class, 'store'])
    ->middleware(['auth', 'verified'])
    ->name('games.this-or-that.store');

Route::get('/games/this-or-that/{userGame}/edit', [ThisOrThatController::class, 'edit'])
    ->middleware(['auth', 'verified'])
    ->name('games.this-or-that.edit');

Route::put('/games/this-or-that/{userGame}', [ThisOrThatController::class, 'update'])
    ->middleware(['auth', 'verified'])
    ->name('games.this-or-that.update');

Route::delete('/games/{userGame}', [ThisOrThatController::class, 'destroy'])
    ->middleware(['auth', 'verified'])
    ->name('games.destroy');

Route::get('/games/this-or-that/{userGame}/play', [ThisOrThatController::class, 'play'])
    ->middleware(['auth', 'verified'])
    ->name('games.this-or-that.play');

// Brackets
Route::get('/games/brackets/create', [BracketsController::class, 'create'])
    ->middleware(['auth', 'verified'])
    ->name('games.brackets.create');

Route::post('/games/brackets/store', [BracketsController::class, 'store'])
    ->middleware(['auth', 'verified'])
    ->name('games.brackets.store');

Route::get('/games/brackets/{userGame}/edit', [BracketsController::class, 'edit'])
    ->middleware(['auth', 'verified'])
    ->name('games.brackets.edit');

Route::put('/games/brackets/{userGame}', [BracketsController::class, 'update'])
    ->middleware(['auth', 'verified'])
    ->name('games.brackets.update');

Route::get('/games/brackets/{userGame}/play', [BracketsController::class, 'play'])
    ->middleware(['auth', 'verified'])
    ->name('games.brackets.play');

// Legal
Route::view('/privacy-policy', 'legal.legal')->name('privacy.policy');

// Auth
Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Social (Phase 1) — live handle check + inline handle/bio saves + dismiss, all from the
    // "finish your profile" card (AJAX, no full page load).
    Route::get('/settings/username-check', [ProfileController::class, 'checkUsername'])->name('profile.username-check');
    Route::post('/profile/handle', [ProfileController::class, 'updateHandle'])->name('profile.handle');
    Route::post('/profile/bio', [ProfileController::class, 'updateBio'])->name('profile.bio');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])
        ->middleware('throttle:10,1')->name('profile.avatar');
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar'])
        ->middleware('throttle:10,1')->name('profile.avatar.remove');
    Route::post('/profile/dismiss-prompt', [ProfileController::class, 'dismissPrompt'])->name('profile.dismiss-prompt');

    // Social (Phase 2) — notifications bell + the send-modal recipient picker.
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/seen', [NotificationController::class, 'seen'])->name('notifications.seen');
    Route::get('/settings/recipients', [UserController::class, 'recipients'])->name('users.recipients');

    Route::view('/legal', 'legal.legal')->name('legal');
});

// Admin tools — gated by the `admin` middleware (404 for everyone else). Currently: ingredient review.
Route::middleware(['auth', 'verified', 'admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/ingredients', [IngredientReviewController::class, 'index'])->name('ingredients');
    Route::post('/ingredients/verify', [IngredientReviewController::class, 'verify'])->name('ingredients.verify');
    Route::post('/ingredients/merge', [IngredientReviewController::class, 'merge'])->name('ingredients.merge');
    Route::post('/ingredients/reject', [IngredientReviewController::class, 'reject'])->name('ingredients.reject');
});

// Social (Phase 1) — follow/unfollow (auth); public profile at /@handle (readable by anyone).
Route::post('/users/{user}/follow', [UserController::class, 'toggleFollow'])
    ->middleware(['auth', 'verified'])->name('users.follow');

// Public profile + its connection lists. The literal "@" prefix can't collide with any reserved
// top-level segment; username is resolved manually in the controller.
Route::get('@{username}/followers', [UserController::class, 'followers'])
    ->where('username', '[A-Za-z0-9_]+')->name('users.followers');
Route::get('@{username}/following', [UserController::class, 'following'])
    ->where('username', '[A-Za-z0-9_]+')->name('users.following');
Route::get('@{username}', [UserController::class, 'show'])
    ->where('username', '[A-Za-z0-9_]+')->name('users.show');

Route::get('/auth/{provider}/redirect', [OAuthController::class, 'redirect'])
    ->whereIn('provider', ['google','facebook'])->name('oauth.redirect');

Route::get('/auth/{provider}/callback', [OAuthController::class, 'callback'])
    ->whereIn('provider', ['google','facebook'])->name('oauth.callback');

require __DIR__.'/auth.php';
