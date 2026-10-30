<?php

namespace ShareCard;

use GdImage;
use RuntimeException;

/**
 * A GD image that draws at a multiple of its final size and downsamples on
 * output.
 *
 * GD does not anti-alias filled shapes: rounded corners, circles, and the
 * ends of a progress bar come out stair-stepped. Drawing at 2x and
 * resampling down averages each edge pixel with its neighbours, which is the
 * anti-aliasing GD will not do itself. Callers work in final-size pixels; the
 * scaling happens here.
 */
final class Canvas
{
    private GdImage $image;

    public function __construct(
        public readonly int $width,
        public readonly int $height,
        private readonly int $scale = 2,
    ) {
        $this->image = self::blank($width * $scale, $height * $scale);
        imagealphablending($this->image, true);
    }

    public function fill(Color $color): void
    {
        imagefilledrectangle($this->image, 0, 0, $this->width * $this->scale - 1, $this->height * $this->scale - 1, $this->allocate($color));
    }

    public function rect(float $x, float $y, float $w, float $h, Color $color): void
    {
        imagefilledrectangle($this->image, $this->px($x), $this->px($y), $this->px($x + $w) - 1, $this->px($y + $h) - 1, $this->allocate($color));
    }

    /**
     * Filled one row at a time, each row inset by the circle equation at the
     * corners. Joining imagefilledrectangle to imagefilledellipse corners
     * looks simpler, but GD draws ellipses about a pixel smaller than asked,
     * which leaves a visible notch where the straight edge meets the curve.
     */
    public function roundedRect(float $x, float $y, float $w, float $h, float $radius, Color $color): void
    {
        [$x1, $y1] = [$this->px($x), $this->px($y)];
        [$width, $height] = [$this->px($x + $w) - $x1, $this->px($y + $h) - $y1];
        $r = min($this->px($radius), intdiv($width, 2), intdiv($height, 2));
        $fill = $this->allocate($color);

        for ($row = 0; $row < $height; $row++) {
            // Distance from this row's centre to the nearest corner circle's centre, vertically.
            $dy = max(0.0, max($r - $row - 0.5, $row + 0.5 - ($height - $r)));
            $inset = (int) round($r - sqrt(max(0.0, $r ** 2 - $dy ** 2)));

            imageline($this->image, $x1 + $inset, $y1 + $row, $x1 + $width - 1 - $inset, $y1 + $row, $fill);
        }
    }

    public function circle(float $cx, float $cy, float $diameter, Color $color): void
    {
        imagefilledellipse($this->image, $this->px($cx), $this->px($cy), $this->px($diameter), $this->px($diameter), $this->allocate($color));
    }

    /** Text with its baseline at $baseline. GD sizes are in points. */
    public function text(string $text, float $x, float $baseline, float $size, string $font, Color $color): void
    {
        imagettftext($this->image, $size * $this->scale, 0, $this->px($x), $this->px($baseline), $this->allocate($color), $font, $text);
    }

    /**
     * $source scaled to cover the box and cropped to its centre, like CSS
     * object-fit: cover, with optionally rounded corners.
     */
    public function image(GdImage $source, float $x, float $y, float $w, float $h, float $radius = 0): void
    {
        $tile = $this->cover($source, $this->px($w), $this->px($h));

        if ($radius > 0) {
            $this->maskRounded($tile, $this->px(min($radius, $w / 2, $h / 2)));
        }

        imagecopy($this->image, $tile, $this->px($x), $this->px($y), 0, 0, imagesx($tile), imagesy($tile));
    }

    /** $source cropped to a circle of $diameter centred on ($cx, $cy). */
    public function circleImage(GdImage $source, float $cx, float $cy, float $diameter): void
    {
        $d = $this->px($diameter);
        $tile = $this->cover($source, $d, $d);
        $this->maskRounded($tile, intdiv($d, 2));

        imagecopy($this->image, $tile, $this->px($cx) - intdiv($d, 2), $this->px($cy) - intdiv($d, 2), 0, 0, $d, $d);
    }

    /** The downsampled image at its final size. */
    public function toImage(): GdImage
    {
        $out = self::blank($this->width, $this->height);
        imagecopyresampled($out, $this->image, 0, 0, 0, 0, $this->width, $this->height, imagesx($this->image), imagesy($this->image));

        return $out;
    }

    public function toPng(): string
    {
        ob_start();
        imagepng($this->toImage(), null, 9);

        return (string) ob_get_clean();
    }

    /** A drawing scale factor, for callers that build source images at canvas resolution. */
    public function scale(): int
    {
        return $this->scale;
    }

    private function px(float $value): int
    {
        return (int) round($value * $this->scale);
    }

    private function allocate(Color $color): int
    {
        $index = imagecolorallocate($this->image, ...$color->channels());

        if ($index === false) {
            throw new RuntimeException("GD could not allocate {$color->hex()}");
        }

        return $index;
    }

    private function cover(GdImage $source, int $w, int $h): GdImage
    {
        [$sw, $sh] = [imagesx($source), imagesy($source)];
        $ratio = max($w / $sw, $h / $sh);
        [$cw, $ch] = [(int) round($w / $ratio), (int) round($h / $ratio)];

        $tile = self::blank($w, $h);
        imagecopyresampled($tile, $source, 0, 0, intdiv($sw - $cw, 2), intdiv($sh - $ch, 2), $w, $h, $cw, $ch);

        return $tile;
    }

    /**
     * Makes the pixels outside rounded corners of radius $r transparent. Only
     * the four corner squares are visited; everything else is inside.
     */
    private function maskRounded(GdImage $tile, int $r): void
    {
        [$w, $h] = [imagesx($tile), imagesy($tile)];
        $clear = imagecolorallocatealpha($tile, 0, 0, 0, 127);

        if ($clear === false) {
            throw new RuntimeException('GD could not allocate a transparent colour');
        }

        imagealphablending($tile, false);

        foreach ([[0, 0, $r, $r], [$w - $r, 0, $w - $r - 1, $r], [0, $h - $r, $r, $h - $r - 1], [$w - $r, $h - $r, $w - $r - 1, $h - $r - 1]] as [$x0, $y0, $cx, $cy]) {
            for ($y = $y0; $y < $y0 + $r; $y++) {
                for ($x = $x0; $x < $x0 + $r; $x++) {
                    if (($x - $cx) ** 2 + ($y - $cy) ** 2 > $r ** 2) {
                        imagesetpixel($tile, $x, $y, $clear);
                    }
                }
            }
        }

        imagealphablending($tile, true);
    }

    private static function blank(int $w, int $h): GdImage
    {
        $image = imagecreatetruecolor(max(1, $w), max(1, $h));

        if ($image === false) {
            throw new RuntimeException("GD could not create a {$w}x{$h} image");
        }

        imagesavealpha($image, true);
        imagealphablending($image, false);
        $clear = imagecolorallocatealpha($image, 0, 0, 0, 127);
        if ($clear !== false) {
            imagefill($image, 0, 0, $clear);
        }

        return $image;
    }
}
