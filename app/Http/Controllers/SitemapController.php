<?php

namespace App\Http\Controllers;

use App\Models\Drink;
use App\Models\Spec;
use App\Models\User;
use Illuminate\Http\Response;

/**
 * Dynamic XML sitemap of the public, indexable surface — static entry points, every public
 * spec, every drink with at least one public version, and real (non-guest) public profiles.
 * All URLs come from route()/APP_URL, so pointing a new domain at the app needs no changes here.
 */
class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = [];

        // Static entry points.
        $urls[] = ['loc' => route('home'), 'priority' => '1.0'];
        $urls[] = ['loc' => route('specs.index'), 'priority' => '0.8'];
        $urls[] = ['loc' => route('discover'), 'priority' => '0.6'];

        // Public specs (route key is the id).
        Spec::where('is_public', true)
            ->select('id', 'updated_at')
            ->orderByDesc('updated_at')
            ->chunk(500, function ($specs) use (&$urls) {
                foreach ($specs as $spec) {
                    $urls[] = ['loc' => route('specs.show', $spec), 'lastmod' => optional($spec->updated_at)->toAtomString(), 'priority' => '0.7'];
                }
            });

        // Drinks with at least one public version (route key is the slug).
        Drink::whereHas('specs', fn ($q) => $q->where('is_public', true))
            ->select('id', 'slug', 'updated_at')
            ->chunk(500, function ($drinks) use (&$urls) {
                foreach ($drinks as $drink) {
                    $urls[] = ['loc' => route('drinks.show', $drink), 'lastmod' => optional($drink->updated_at)->toAtomString(), 'priority' => '0.6'];
                }
            });

        // Public profiles — real accounts (not guests) with a handle and public specs.
        User::whereNotNull('username')
            ->where('is_guest', false)
            ->whereHas('specs', fn ($q) => $q->where('is_public', true))
            ->select('id', 'username', 'updated_at')
            ->chunk(500, function ($users) use (&$urls) {
                foreach ($users as $user) {
                    $urls[] = ['loc' => route('users.show', $user->username), 'lastmod' => optional($user->updated_at)->toAtomString(), 'priority' => '0.5'];
                }
            });

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.htmlspecialchars($u['loc'], ENT_XML1 | ENT_QUOTES, 'UTF-8').'</loc>';
            if (! empty($u['lastmod'])) {
                $xml .= '<lastmod>'.$u['lastmod'].'</lastmod>';
            }
            $xml .= '<priority>'.$u['priority'].'</priority></url>'."\n";
        }
        $xml .= '</urlset>'."\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
