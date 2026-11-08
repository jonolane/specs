<?php

namespace Tests\Unit;

use App\Services\ImageProcessor;
use Tests\TestCase;

class ImageProcessorTest extends TestCase
{
    private function png(int $w, int $h): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefilledrectangle($im, 0, 0, $w, $h, imagecolorallocate($im, 180, 40, 50));
        ob_start();
        imagepng($im);
        $bytes = ob_get_clean();
        imagedestroy($im);

        return $bytes;
    }

    public function test_downscales_large_images_and_reencodes_to_jpeg(): void
    {
        $big = $this->png(3000, 2000);
        $this->assertTrue(ImageProcessor::needsWork($big));

        $out = ImageProcessor::process($big, null);
        $info = getimagesizefromstring($out);

        $this->assertSame(IMAGETYPE_JPEG, $info[2]);
        $this->assertLessThanOrEqual(ImageProcessor::MAX, max($info[0], $info[1]));
        $this->assertSame(1600, $info[0]); // 3000x2000 → 1600x1067
    }

    public function test_leaves_a_small_jpeg_alone(): void
    {
        $im = imagecreatetruecolor(400, 400);
        ob_start();
        imagejpeg($im);
        $small = ob_get_clean();
        imagedestroy($im);

        $this->assertFalse(ImageProcessor::needsWork($small));
    }

    public function test_returns_null_for_undecodable_bytes(): void
    {
        $this->assertNull(ImageProcessor::process('not an image', null));
    }
}
