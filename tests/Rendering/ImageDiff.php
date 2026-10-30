<?php

namespace ShareCard\Tests\Rendering;

use GdImage;
use RuntimeException;

/** Pixel comparison for golden-image tests. */
final class ImageDiff
{
    /**
     * The share of pixels where any channel differs by more than $tolerance.
     * The tolerance absorbs anti-aliasing noise; a moved element or a changed
     * colour still changes thousands of pixels.
     */
    public static function ratio(GdImage $actual, GdImage $expected, int $tolerance = 16): float
    {
        [$w, $h] = [imagesx($expected), imagesy($expected)];

        if (imagesx($actual) !== $w || imagesy($actual) !== $h) {
            return 1.0;
        }

        $different = 0;
        for ($y = 0; $y < $h; $y++) {
            for ($x = 0; $x < $w; $x++) {
                $a = imagecolorat($actual, $x, $y);
                $b = imagecolorat($expected, $x, $y);

                if ($a !== $b && (
                    abs((($a >> 16) & 0xFF) - (($b >> 16) & 0xFF)) > $tolerance
                    || abs((($a >> 8) & 0xFF) - (($b >> 8) & 0xFF)) > $tolerance
                    || abs(($a & 0xFF) - ($b & 0xFF)) > $tolerance
                )) {
                    $different++;
                }
            }
        }

        return $different / ($w * $h);
    }

    /** The actual image with every differing pixel painted magenta, for eyeballing a failure. */
    public static function highlight(GdImage $actual, GdImage $expected, int $tolerance = 16): GdImage
    {
        $out = imagecreatetruecolor(imagesx($actual), imagesy($actual));
        if ($out === false) {
            throw new RuntimeException('GD could not create the diff image');
        }

        imagecopy($out, $actual, 0, 0, 0, 0, imagesx($actual), imagesy($actual));
        $magenta = (int) imagecolorallocate($out, 255, 0, 255);

        for ($y = 0; $y < min(imagesy($actual), imagesy($expected)); $y++) {
            for ($x = 0; $x < min(imagesx($actual), imagesx($expected)); $x++) {
                $a = imagecolorat($actual, $x, $y);
                $b = imagecolorat($expected, $x, $y);

                if (max(abs((($a >> 16) & 0xFF) - (($b >> 16) & 0xFF)), abs((($a >> 8) & 0xFF) - (($b >> 8) & 0xFF)), abs(($a & 0xFF) - ($b & 0xFF))) > $tolerance) {
                    imagesetpixel($out, $x, $y, $magenta);
                }
            }
        }

        return $out;
    }
}
