<?php

namespace ShareCard;

use GdImage;
use RuntimeException;

/**
 * The cover image for a campaign without a photo: a vertical gradient in the
 * brand colour with a few soft accent circles.
 *
 * The layout is seeded from the title, so a campaign keeps the same pattern
 * every time its card is rendered, and two campaigns with the same colours
 * still look different.
 */
final class Pattern
{
    public static function draw(int $width, int $height, Color $primary, Color $accent, string $seed): GdImage
    {
        $image = imagecreatetruecolor(max(1, $width), max(1, $height));

        if ($image === false) {
            throw new RuntimeException("GD could not create a {$width}x{$height} image");
        }

        // The gradient stays in the brand hue; only the circles carry the
        // accent. Blending the accent into the base turns most pairs brown.
        $top = $primary->mix(Color::white(), 0.14);
        $bottom = $primary->mix(Color::ink(), 0.2);

        for ($y = 0; $y < $height; $y++) {
            $row = $top->mix($bottom, $y / max(1, $height - 1));
            imageline($image, 0, $y, $width - 1, $y, self::allocate($image, $row));
        }

        mt_srand(crc32($seed));
        imagealphablending($image, true);

        for ($i = 0; $i < 7; $i++) {
            $diameter = (int) (min($width, $height) * mt_rand(35, 110) / 100);
            [$tint, $alpha] = $i % 2 === 0 ? [$accent, mt_rand(78, 98)] : [Color::white(), mt_rand(104, 116)];
            // GD alpha runs from 0 (opaque) to 127 (transparent).
            $color = imagecolorallocatealpha($image, ...[...$tint->channels(), $alpha]);

            if ($color !== false) {
                imagefilledellipse($image, mt_rand(0, $width), mt_rand(0, $height), $diameter, $diameter, $color);
            }
        }

        mt_srand();

        return $image;
    }

    private static function allocate(GdImage $image, Color $color): int
    {
        $index = imagecolorallocate($image, ...$color->channels());

        if ($index === false) {
            throw new RuntimeException("GD could not allocate {$color->hex()}");
        }

        return $index;
    }
}
