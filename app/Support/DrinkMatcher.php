<?php

namespace App\Support;

use App\Models\Drink;
use Illuminate\Support\Str;

/**
 * Matches a free-text spec title to a canonical Drink.
 *
 * - normalize(): the match key (lowercased, de-articled, whitespace-collapsed).
 * - classify(): what the New Spec form shows — exact (auto-group), fuzzy (ask),
 *   or none (new drink).
 * - findOrCreateByName(): used on save + backfill to guarantee every spec links
 *   to a drink, grouping by exact normalized name only (never fuzzy — fuzzy
 *   grouping is a decision only a human should confirm).
 */
class DrinkMatcher
{
    public function normalize(string $name): string
    {
        $n = Str::lower(trim($name));
        $n = preg_replace('/^(the|a|an)\s+/', '', $n);     // drop leading article
        $n = preg_replace('/[^\p{L}\p{N}\s]/u', '', $n);   // strip punctuation/accifiers' marks kept by \p{L}
        $n = preg_replace('/\s+/', ' ', $n);               // collapse whitespace

        return trim($n);
    }

    // Exact grouping key match -> find; else create a fresh canonical drink.
    public function findOrCreateByName(string $name, ?string $category = null): Drink
    {
        $key = $this->normalize($name);

        $drink = Drink::where('match_key', $key)->first();

        if ($drink) {
            // Fill in a representative category if the drink didn't have one yet.
            if (! $drink->category && $category) {
                $drink->update(['category' => $category]);
            }

            return $drink;
        }

        return Drink::create([
            'name'      => trim($name),
            'slug'      => $this->uniqueSlug($name),
            'match_key' => $key,
            'category'  => $category,
        ]);
    }

    /**
     * Classify a typed name for the New Spec form.
     * Returns ['kind' => 'exact'|'fuzzy'|'none', 'drink' => Drink|null].
     */
    public function classify(string $q): array
    {
        $nq = $this->normalize($q);

        if (mb_strlen($nq) < 2) {
            return ['kind' => 'none', 'drink' => null];
        }

        // Exact: match_key equals, or appears in the aliases list.
        $exact = Drink::where('match_key', $nq)->first();
        if ($exact) {
            return ['kind' => 'exact', 'drink' => $exact];
        }

        // Fuzzy: pull a small candidate set and score prefix / contains / small edits.
        // The short shared-prefix clause lets near-miss typos ("negronni") surface
        // so levenshtein can catch them, not just substring matches.
        $prefix = mb_substr($nq, 0, 3);
        $candidates = Drink::where('specs_count', '>', 0)
            ->where(function ($w) use ($nq, $prefix) {
                $w->where('match_key', 'like', $nq.'%')
                    ->orWhere('match_key', 'like', '%'.$nq.'%')
                    ->orWhere('match_key', 'like', $prefix.'%')              // same 3-char start → typos
                    ->orWhereRaw('? like ? || match_key || ?', [$nq, '%', '%']); // drink name appears inside nq (riff)
            })
            ->limit(40)
            ->get();

        $best = null;
        $bestScore = PHP_INT_MAX;

        foreach ($candidates as $d) {
            $dn = $d->match_key;
            $score = PHP_INT_MAX;

            if (str_starts_with($dn, $nq) && mb_strlen($nq) >= 3) {
                $score = 0;                                  // still-typing prefix
            } elseif (str_contains($nq, $dn) && mb_strlen($dn) >= 4) {
                $score = 1;                                  // riff that contains the drink name
            } else {
                $dist = levenshtein($nq, $dn);
                if ($dist <= 2 && abs(mb_strlen($nq) - mb_strlen($dn)) <= 3) {
                    $score = 1 + $dist;                      // close typo
                }
            }

            if ($score < $bestScore) {
                $bestScore = $score;
                $best = $d;
            }
        }

        return $best
            ? ['kind' => 'fuzzy', 'drink' => $best]
            : ['kind' => 'none', 'drink' => null];
    }

    public function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'drink';
        $slug = $base;
        $n = 1;

        while (Drink::where('slug', $slug)->exists()) {
            $slug = $base.'-'.(++$n);
        }

        return $slug;
    }
}
