<?php

namespace App\Services;

use App\Models\Spec;
use Illuminate\Support\Facades\Storage;

/**
 * Renders the 1200×630 share card (the og:image) for a spec, using GD + the bundled EB Garamond font so it
 * works on any host (no SVG delegate or system fonts required). The card shows the title, the full pour WITH
 * amounts, and who made it, on the Specs velvet ground.
 *
 * Drawing happens in logical 1200×630 coordinates but on a canvas scaled up by SS (supersampling); the final
 * image is downsampled back to 1200×630, which keeps the serif text crisp instead of soft. Output is
 * deterministic for a given spec state; callers cache it keyed by spec id + updated_at.
 */
class SpecShareImage
{
    public const W = 1200;
    public const H = 630;

    /** Bump when the card design changes so cached images regenerate. */
    public const VERSION = 7;

    private const PAD = 84;
    private const SS = 2;            // supersample factor

    private string $serifBold;
    private string $serif;
    private int $k;

    public function __construct()
    {
        $this->serifBold = resource_path('fonts/EBGaramond-SemiBold.ttf');
        $this->serif = resource_path('fonts/EBGaramond-Regular.ttf');
        $this->k = self::SS;
    }

    /**
     * Ensure the spec's card is generated and cached on the share disk; returns the disk path. Keyed by
     * spec id + updated_at + VERSION so edits/design-bumps re-cut it. Call this to PRE-WARM the card (on
     * save, or when the share page renders) so link scrapers always hit a ready image instead of a slow
     * cold generation that can time out and drop the preview.
     */
    public static function cache(Spec $spec): string
    {
        $disk = \Illuminate\Support\Facades\Storage::disk(config('specs.avatar_disk'));
        $path = 'share-cards/'.$spec->id.'-'.$spec->updated_at->timestamp.'-v'.self::VERSION.'.png';

        if (! $disk->exists($path)) {
            $disk->put($path, (new self())->render($spec->loadMissing(['user', 'ingredients', 'drink'])), 'public');
        }

        return $path;
    }

    /** Render the card and return raw PNG bytes. */
    public function render(Spec $spec): string
    {
        $img = imagecreatetruecolor(self::W * $this->k, self::H * $this->k);
        imagealphablending($img, true);
        imagesavealpha($img, true);

        $ground = $this->c($img, 0x0b, 0x10, 0x0d);
        $cream  = $this->c($img, 0xef, 0xf1, 0xea);
        $muted  = $this->c($img, 0xc9, 0xcf, 0xc4);
        $brass  = $this->c($img, 0xd7, 0xa9, 0x4f);
        $velvet = $this->c($img, 0xc3, 0x32, 0x36);
        $faint  = $this->c($img, 0xa9, 0xb0, 0xa4);

        $this->rect($img, 0, 0, self::W, self::H, $ground);
        // Velvet glow, varied per spec (deterministic — a given spec always renders the same). $peak is the
        // actual centre opacity, kept low so most cards are moody, not bright; brightness, spread, position
        // and a separate amber tint all shift independently so cards read as distinct.
        $token = (string) ($spec->share_token ?: $spec->id);
        $a = crc32($token);
        $b2 = crc32('tint:'.$token);
        $f = fn (int $s) => (($a >> $s) % 1000) / 1000.0;
        $peak   = 0.03 + $f(3) * 0.11;                 // 0.03..0.14  (dim; ceiling well below before)
        $radius = 360 + (int) ($f(9) * 220);           // 360..580   (contained corner, not a full wash)
        $cx     = 0.80 + $f(15) * 0.18;                // 0.80..0.98
        $cy     = -0.05 + $f(21) * 0.32;               // -0.05..0.27
        $amber  = 0.015 + ($b2 % 1000) / 1000.0 * 0.075; // 0.015..0.09 (some cards warmer, some pure dark-red)
        $this->glow($img, (int) (self::W * $cx), (int) (self::H * $cy), $radius, 0xc3, 0x32, 0x36, $peak);
        $this->glow($img, (int) (self::W * 0.99), (int) (self::H * 1.05), 440, 0xd7, 0xa9, 0x4f, $amber);

        // Photo variant: when the spec (or its drink) has an image, render it as a right-hand panel and
        // squeeze the text into the left column. No image → the original full-width velvet card, unchanged.
        $photoSrc = null;
        if ($bytes = $this->loadPhotoBytes($spec)) {
            $photoSrc = @imagecreatefromstring($bytes) ?: null;
        }
        $hasPhoto = $photoSrc !== null;
        $px1 = (int) (self::W * 0.56);
        if ($hasPhoto) {
            $this->drawPhotoPanel($img, $photoSrc, $px1);
        }

        $left = self::PAD;
        $right = $hasPhoto ? ($px1 - 56) : (self::W - self::PAD);
        $maxw = $right - $left;

        // brand
        $this->text($img, 'Specs', $this->serifBold, 40, $left, 128, $cream);
        $brandW = $this->width('Specs', $this->serifBold, 40);
        $this->ellipse($img, $left + $brandW + 16, 120, 12, 12, $velvet);

        // kicker
        $this->text($img, $this->spaced('COCKTAIL SPEC'), $this->serif, 21, $left, 172, $brass);

        // bottom-up layout so nothing collides
        $footY = self::H - self::PAD;

        // Title: full size on one line; step down once it wraps so two-line titles don't feel crammed.
        $title = $spec->title ?: 'Untitled';
        $titleSize = 98;
        $titleLines = $this->wrap($title, $this->serifBold, $titleSize, $maxw);
        if (count($titleLines) > 1) {
            $titleSize = 80;
            $titleLines = $this->wrap($title, $this->serifBold, $titleSize, $maxw);
            if (count($titleLines) > 2) {
                $titleSize = 64;
                $titleLines = array_slice($this->wrap($title, $this->serifBold, $titleSize, $maxw), 0, 2);
            }
        }
        $lineH = (int) round($titleSize * 1.1);

        [$pourLines, $pourSize] = $this->pourFit($spec, $this->serif, $maxw);
        $pourLineH = (int) round($pourSize * 1.4);

        $pourBottom = $footY - 80;
        $pourTop = $pourBottom - max(0, count($pourLines) - 1) * $pourLineH;
        foreach ($pourLines as $i => $line) {
            $this->textMarkup($img, $line, $pourSize, $left, $pourTop + $i * $pourLineH, $muted, $cream);
        }

        $titleBottom = ($pourLines ? $pourTop : $footY - 80) - 66;
        $titleTop = $titleBottom - (count($titleLines) - 1) * $lineH;
        foreach ($titleLines as $i => $line) {
            $this->text($img, $line, $this->serifBold, $titleSize, $left, $titleTop + $i * $lineH, $cream);
        }

        // foot: avatar + handle (left), method tag (right)
        $user = $spec->user;
        $ar = 27;
        $acx = $left + $ar;
        $acy = $footY - 10;
        if (! $this->drawAvatar($img, $user, $acx, $acy, $ar)) {
            // fallback: velvet disc with the initial
            $initial = strtoupper(mb_substr($user->name ?? $user->username ?? '?', 0, 1));
            $this->ellipse($img, $acx, $acy, $ar * 2, $ar * 2, $velvet);
            $iw = $this->width($initial, $this->serifBold, 28);
            $this->text($img, $initial, $this->serifBold, 28, $acx - (int) ($iw / 2), $acy + 11, $cream);
        }

        $handle = '@'.($user->username ?? 'someone');
        $this->textMarkup($img, 'by **'.$handle.'**', 30, $acx + $ar + 22, $footY, $faint, $cream);

        if ($spec->method && ! $hasPhoto) {
            $tag = ucfirst(strtolower($spec->method));
            $ts = 22;
            $tw = $this->width($tag, $this->serif, $ts);
            $padx = 22; $tagH = 46;
            $tx1 = $right - $tw - $padx * 2;
            $ty1 = $footY - 32;
            $this->roundedBorder($img, $tx1, $ty1, $right, $ty1 + $tagH, 23, 0xd7, 0xa9, 0x4f, 80);
            $this->text($img, $tag, $this->serif, $ts, $tx1 + $padx, $ty1 + 31, $brass);
        }

        $this->checker($img);

        // downsample supersampled canvas → crisp 1200×630
        $out = imagescale($img, self::W, self::H, IMG_BICUBIC);
        imagesavealpha($out, true);
        imagedestroy($img);

        ob_start();
        imagepng($out);
        $png = ob_get_clean();
        imagedestroy($out);

        return $png;
    }

    /**
     * The pour ("2 oz Rye · 1 oz Cognac · …") laid out to SHOW EVERY ingredient when at all possible:
     * it keeps the full list and shrinks the font (and allows up to 3 lines) until everything fits. The
     * ellipsis (dropping whole ingredients) is a last resort only for absurdly long lists.
     *
     * @return array{0: string[], 1: int}  [wrapped lines, chosen font size]
     */
    private function pourFit(Spec $spec, string $font, int $maxw): array
    {
        $parts = $spec->ingredients
            ->map(fn ($i) => trim(($i->formatted_amount ? $i->formatted_amount.' ' : '').$i->display_name))
            ->filter()->values()->all();

        if (! $parts) {
            return [[], 33];
        }

        $full = implode('  ·  ', $parts);
        $max = 33; $min = 24; $maxLines = 3;

        // 1) prefer 2 lines, then 3 — at the largest font that fits.
        foreach ([2, 3] as $lines) {
            for ($size = $max; $size >= $min; $size--) {
                $wrapped = $this->wrap($full, $font, $size, $maxw);
                if (count($wrapped) <= $lines) {
                    return [$wrapped, $size];
                }
            }
        }

        // 2) last resort — drop whole ingredients with a trailing "…" (never mid-word).
        for ($n = count($parts) - 1; $n >= 1; $n--) {
            $line = implode('  ·  ', array_slice($parts, 0, $n)).'  ·  …';
            $wrapped = $this->wrap($line, $font, $min, $maxw);
            if (count($wrapped) <= $maxLines) {
                return [$wrapped, $min];
            }
        }

        return [array_slice($this->wrap($parts[0].'  ·  …', $font, $min, $maxw), 0, $maxLines), $min];
    }

    /** Draw the user's profile picture clipped into a circle at the given logical centre/radius.
     *  Uploaded avatars are read straight off the disk; external (OAuth) avatars are fetched by URL.
     *  Returns false when there's no usable image, so the caller can fall back to the initial. */
    private function drawAvatar($img, $user, int $cx, int $cy, int $r): bool
    {
        $bytes = null;
        try {
            if (! empty($user->avatar_path)) {
                $disk = Storage::disk(config('specs.avatar_disk'));
                $bytes = $disk->exists($user->avatar_path) ? $disk->get($user->avatar_path) : null;
            } elseif (! empty($user->avatar) && str_starts_with($user->avatar, 'http')) {
                $bytes = @file_get_contents($user->avatar, false, stream_context_create(['http' => ['timeout' => 4], 'https' => ['timeout' => 4]])) ?: null;
            }
        } catch (\Throwable $e) {
            $bytes = null;
        }
        if (! $bytes) {
            return false;
        }

        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            return false;
        }

        $d = $r * 2 * $this->k;                        // device diameter
        $sw = imagesx($src); $sh = imagesy($src);
        $side = min($sw, $sh);
        $sx = (int) (($sw - $side) / 2); $sy = (int) (($sh - $side) / 2);

        $dst = imagecreatetruecolor($d, $d);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefill($dst, 0, 0, $transparent);
        imagealphablending($dst, true);
        imagecopyresampled($dst, $src, 0, 0, $sx, $sy, $d, $d, $side, $side); // square cover

        // circular cut-out (hard edge; the final downsample antialiases it)
        imagealphablending($dst, false);
        $rad = $d / 2;
        for ($y = 0; $y < $d; $y++) {
            for ($x = 0; $x < $d; $x++) {
                $dx = $x - $rad + 0.5; $dy = $y - $rad + 0.5;
                if ($dx * $dx + $dy * $dy > $rad * $rad) {
                    imagesetpixel($dst, $x, $y, $transparent);
                }
            }
        }
        imagesavealpha($dst, true);

        imagealphablending($img, true);
        imagecopy($img, $dst, ($cx - $r) * $this->k, ($cy - $r) * $this->k, 0, 0, $d, $d);

        imagedestroy($src);
        imagedestroy($dst);

        return true;
    }

    /** Raw bytes of the spec's photo (own upload, else its drink's curated image); null if none.
     *  Hosted paths are read off the disk; absolute URLs (e.g. a hot-linked drink image) are fetched. */
    private function loadPhotoBytes(Spec $spec): ?string
    {
        $disk = Storage::disk(config('specs.avatar_disk'));

        foreach ([$spec->image_path, $spec->drink?->image_path] as $path) {
            if (empty($path)) {
                continue;
            }
            try {
                if (str_starts_with($path, 'http')) {
                    $bytes = @file_get_contents($path, false, stream_context_create(['http' => ['timeout' => 5], 'https' => ['timeout' => 5]])) ?: null;
                } else {
                    $bytes = $disk->exists($path) ? $disk->get($path) : null;
                }
                if ($bytes) {
                    return $bytes;
                }
            } catch (\Throwable $e) {
                // try the next source
            }
        }

        return null;
    }

    /** Cover-crop the decoded photo into the right-hand panel (from logical x=$px1 to the right edge),
     *  then feather its left edge into the dark ground so there's no hard seam with the text column. */
    private function drawPhotoPanel($img, $src, int $px1): void
    {
        $pw = (self::W - $px1) * $this->k;
        $ph = self::H * $this->k;
        $sw = imagesx($src);
        $sh = imagesy($src);

        $scale = max($pw / $sw, $ph / $sh);
        $cw = (int) ceil($pw / $scale);
        $ch = (int) ceil($ph / $scale);
        $sx = (int) (($sw - $cw) / 2);
        $sy = (int) (($sh - $ch) / 2);

        imagealphablending($img, true);
        imagecopyresampled($img, $src, $px1 * $this->k, 0, $sx, $sy, $pw, $ph, $cw, $ch);
        imagedestroy($src);

        // left-edge gradient: opaque ground at the seam → transparent over ~150px, blending photo into text side
        $blend = 150 * $this->k;
        $x0 = $px1 * $this->k;
        for ($i = 0; $i < $blend; $i++) {
            $alpha = (int) round(127 * ($i / $blend));
            $col = imagecolorallocatealpha($img, 0x0b, 0x10, 0x0d, $alpha);
            imagefilledrectangle($img, $x0 + $i, 0, $x0 + $i, $ph, $col);
        }
    }

    // ---- GD helpers (take LOGICAL coords/sizes; scale internally by $k) ----

    private function c($img, int $r, int $g, int $b)
    {
        return imagecolorallocate($img, $r, $g, $b);
    }

    private function text($img, string $s, string $font, int $size, int $x, int $y, $color): void
    {
        imagettftext($img, $size * $this->k, 0, $x * $this->k, $y * $this->k, $color, $font, $s);
    }

    /** Draw text where **bold** segments switch to the emphasis colour. */
    private function textMarkup($img, string $s, int $size, int $x, int $y, $base, $strong): void
    {
        $cx = $x;
        foreach (preg_split('/(\*\*.*?\*\*)/', $s, -1, PREG_SPLIT_NO_EMPTY | PREG_SPLIT_DELIM_CAPTURE) as $seg) {
            $bold = str_starts_with($seg, '**') && str_ends_with($seg, '**');
            $txt = $bold ? substr($seg, 2, -2) : $seg;
            $this->text($img, $txt, $this->serif, $size, $cx, $y, $bold ? $strong : $base);
            $cx += $this->width($txt, $this->serif, $size);
        }
    }

    /** Logical pixel width of a string at a given logical size. */
    private function width(string $s, string $font, int $size): int
    {
        $b = imagettfbbox($size * $this->k, 0, $font, $s);

        return (int) round(abs($b[2] - $b[0]) / $this->k);
    }

    private function wrap(string $s, string $font, int $size, int $maxw): array
    {
        $words = preg_split('/\s+/', trim($s));
        $lines = [];
        $cur = '';
        foreach ($words as $w) {
            $try = $cur === '' ? $w : $cur.' '.$w;
            if ($this->width($try, $font, $size) <= $maxw) {
                $cur = $try;
            } else {
                if ($cur !== '') $lines[] = $cur;
                $cur = $w;
            }
        }
        if ($cur !== '') $lines[] = $cur;

        return $lines ?: [''];
    }

    private function spaced(string $s): string
    {
        return implode("\u{2009}", mb_str_split($s));
    }

    private function rect($img, int $x1, int $y1, int $x2, int $y2, $color): void
    {
        imagefilledrectangle($img, $x1 * $this->k, $y1 * $this->k, $x2 * $this->k, $y2 * $this->k, $color);
    }

    private function ellipse($img, int $cx, int $cy, int $w, int $h, $color): void
    {
        imagefilledellipse($img, $cx * $this->k, $cy * $this->k, $w * $this->k, $h * $this->k, $color);
    }

    /** Soft radial glow where $peak is the ACTUAL centre opacity (0..1), so brightness is controlled
     *  precisely. Stacks faint concentric fills; the per-layer alpha is derived so the overlap reaches
     *  exactly $peak at the centre, and the radius easing makes the fade into the dark gradual. */
    private function glow($img, int $cx, int $cy, int $radius, int $r, int $g, int $b, float $peak): void
    {
        $steps = 72;
        $peak = max(0.0, min(0.7, $peak));
        $p = 1 - pow(1 - $peak, 1 / $steps);           // per-layer opacity to reach $peak at the centre
        $alpha = max(0, min(126, (int) round(127 * (1 - $p))));
        for ($i = $steps; $i > 0; $i--) {
            $rad = (int) ($radius * pow($i / $steps, 0.9));
            $col = imagecolorallocatealpha($img, $r, $g, $b, $alpha);
            imagefilledellipse($img, $cx * $this->k, $cy * $this->k, $rad * 2 * $this->k, $rad * 2 * $this->k, $col);
        }
    }

    private function roundedBorder($img, int $x1, int $y1, int $x2, int $y2, int $r, int $cr, int $cg, int $cb, int $alpha): void
    {
        $c = imagecolorallocatealpha($img, $cr, $cg, $cb, $alpha);
        [$x1, $y1, $x2, $y2, $r] = [$x1 * $this->k, $y1 * $this->k, $x2 * $this->k, $y2 * $this->k, $r * $this->k];
        imageline($img, $x1 + $r, $y1, $x2 - $r, $y1, $c);
        imageline($img, $x1 + $r, $y2, $x2 - $r, $y2, $c);
        imageline($img, $x1, $y1 + $r, $x1, $y2 - $r, $c);
        imageline($img, $x2, $y1 + $r, $x2, $y2 - $r, $c);
        imagearc($img, $x1 + $r, $y1 + $r, $r * 2, $r * 2, 180, 270, $c);
        imagearc($img, $x2 - $r, $y1 + $r, $r * 2, $r * 2, 270, 360, $c);
        imagearc($img, $x1 + $r, $y2 - $r, $r * 2, $r * 2, 90, 180, $c);
        imagearc($img, $x2 - $r, $y2 - $r, $r * 2, $r * 2, 0, 90, $c);
    }

    private function checker($img): void
    {
        $size = 15;
        $y = self::H - $size;
        $faded = imagecolorallocatealpha($img, 0xd7, 0xa9, 0x4f, 70);
        for ($x = 0; $x < self::W; $x += $size * 2) {
            imagefilledrectangle($img, $x * $this->k, $y * $this->k, ($x + $size) * $this->k, self::H * $this->k, $faded);
        }
    }
}
