<?php

namespace App\Http\Controllers;

use App\Models\Spec;
use App\Services\SpecShareImage;
use Illuminate\Support\Facades\Storage;

/**
 * Public, login-free sharing of a spec by its unguessable share token. Works for public AND private specs
 * (holding the token is the authorization), so people can pass a recipe along outside the app. The card
 * image (og:image) is generated once and cached to disk, re-cut automatically when the spec changes.
 */
class SpecShareController extends Controller
{
    /** The shared spec page — same read-only view as a normal spec, with the rich card as its link preview. */
    public function show(string $token)
    {
        $spec = Spec::where('share_token', $token)->firstOrFail();
        $spec->load(['user', 'ingredients', 'drink']);

        // Pre-warm the card BEFORE returning HTML, so a link scraper's follow-up og:image fetch is a fast
        // cache hit (not a cold generation that can time out → preview drops to a plain link).
        try {
            SpecShareImage::cache($spec);
        } catch (\Throwable $e) {
            report($e); // never let card generation break the page; it'll lazily generate on card.png
        }

        $isSaved = auth()->check() && auth()->user()->savedSpecs()->whereKey($spec->id)->exists();
        $ogImageUrl = route('share.card', $spec->share_token);

        return view('specs.show', compact('spec', 'isSaved', 'ogImageUrl'));
    }

    /** The generated 1200×630 share card. Cached per spec + updated_at so edits bust it automatically. */
    public function card(string $token)
    {
        $spec = Spec::where('share_token', $token)->with(['user', 'ingredients'])->firstOrFail();

        $path = SpecShareImage::cache($spec);

        return response(Storage::disk(config('specs.avatar_disk'))->get($path), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
