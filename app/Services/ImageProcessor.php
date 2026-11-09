<?php

namespace App\Services;

/**
 * Normalizes user-uploaded photos with GD (no extra dependency): corrects EXIF rotation (phone photos),
 * downscales to a sane max so we don't serve/store multi-MB originals behind a thumbnail, and re-encodes
 * as JPEG. Used on upload (SpecController) and by the `specs:resize-images` backfill.
 */
class ImageProcessor
{
    public const MAX = 1600;      // longest-side cap in px
    public const QUALITY = 82;

    /**
     * @param  string       $bytes      raw image bytes
     * @param  string|null  $exifPath   a readable file path to pull EXIF orientation from (JPEGs only); null = skip
     * @return string|null  processed JPEG bytes, or null if the image couldn't be decoded
     */
    public static function process(string $bytes, ?string $exifPath = null): ?string
    {
        // Decoding a high-res source (a 25MP stock photo ≈ 100MB in RAM) can blow a 128M limit — give GD room.
        $limit = (int) ini_get('memory_limit');     // "128M" → 128; "-1" (unlimited) → -1
        if ($limit !== -1 && $limit < 512) {
            @ini_set('memory_limit', '512M');
        }

        $img = @imagecreatefromstring($bytes);
        if (! $img) {
            return null;
        }

        $img = self::applyExifOrientation($img, $exifPath);

        // Downscale if either side exceeds the cap.
        $w = imagesx($img);
        $h = imagesy($img);
        if (max($w, $h) > self::MAX) {
            $scale = self::MAX / max($w, $h);
            $resized = imagescale($img, (int) round($w * $scale), (int) round($h * $scale), IMG_BICUBIC);
            if ($resized) {
                imagedestroy($img);
                $img = $resized;
            }
        }

        // Flatten onto white so any transparency doesn't turn black in JPEG.
        $flat = imagecreatetruecolor(imagesx($img), imagesy($img));
        $white = imagecolorallocate($flat, 255, 255, 255);
        imagefilledrectangle($flat, 0, 0, imagesx($img), imagesy($img), $white);
        imagecopy($flat, $img, 0, 0, 0, 0, imagesx($img), imagesy($img));
        imagedestroy($img);

        ob_start();
        imagejpeg($flat, null, self::QUALITY);
        $out = ob_get_clean();
        imagedestroy($flat);

        return $out ?: null;
    }

    /** True when the image is already a JPEG within the size cap (so a backfill can skip it, no quality loss). */
    public static function needsWork(string $bytes): bool
    {
        $info = @getimagesizefromstring($bytes);
        if (! $info) {
            return false; // undecodable — leave it alone
        }
        $tooBig = max($info[0], $info[1]) > self::MAX;
        $notJpeg = ($info[2] ?? null) !== IMAGETYPE_JPEG;

        return $tooBig || $notJpeg;
    }

    private static function applyExifOrientation($img, ?string $exifPath)
    {
        if (! $exifPath || ! function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($exifPath);
        $orientation = $exif['Orientation'] ?? 0;
        $degrees = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;
        if ($degrees === 0) {
            return $img;
        }
        $rotated = imagerotate($img, $degrees, 0);
        if ($rotated) {
            imagedestroy($img);
            return $rotated;
        }

        return $img;
    }
}
