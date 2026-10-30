<?php

namespace ShareCard;

use InvalidArgumentException;

/**
 * An sRGB colour, with the WCAG contrast maths the renderer uses to keep
 * text readable on whatever brand colours a campaign is configured with.
 */
final readonly class Color
{
    /** Contrast WCAG asks of body text. */
    public const TEXT_CONTRAST = 4.5;

    /** Contrast WCAG asks of large text and graphical objects such as a progress bar. */
    public const GRAPHIC_CONTRAST = 3.0;

    public function __construct(public int $r, public int $g, public int $b)
    {
        foreach ([$r, $g, $b] as $channel) {
            if ($channel < 0 || $channel > 255) {
                throw new InvalidArgumentException("Colour channel out of range: {$channel}");
            }
        }
    }

    public static function fromHex(string $hex): self
    {
        $hex = ltrim(trim($hex), '#');

        if (preg_match('/^[0-9a-f]{3}$/i', $hex)) {
            $hex = $hex[0].$hex[0].$hex[1].$hex[1].$hex[2].$hex[2];
        }

        if (! preg_match('/^[0-9a-f]{6}$/i', $hex)) {
            throw new InvalidArgumentException("Not a hex colour: #{$hex}");
        }

        return new self((int) hexdec(substr($hex, 0, 2)), (int) hexdec(substr($hex, 2, 2)), (int) hexdec(substr($hex, 4, 2)));
    }

    public static function white(): self
    {
        return new self(255, 255, 255);
    }

    /** Near-black ink: softer than #000 on large surfaces, still above 15:1 on white. */
    public static function ink(): self
    {
        return new self(17, 24, 39);
    }

    /**
     * The channels typed the way GD's colour functions demand. The constructor
     * already rejects anything outside 0-255; the clamp proves it to the type
     * checker.
     *
     * @return array{int<0, 255>, int<0, 255>, int<0, 255>}
     */
    public function channels(): array
    {
        return [max(0, min(255, $this->r)), max(0, min(255, $this->g)), max(0, min(255, $this->b))];
    }

    public function hex(): string
    {
        return sprintf('#%02x%02x%02x', $this->r, $this->g, $this->b);
    }

    /** WCAG 2 relative luminance. */
    public function luminance(): float
    {
        $linear = static function (int $channel): float {
            $c = $channel / 255;

            return $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;
        };

        return 0.2126 * $linear($this->r) + 0.7152 * $linear($this->g) + 0.0722 * $linear($this->b);
    }

    public function contrastWith(self $other): float
    {
        [$light, $dark] = $this->luminance() >= $other->luminance()
            ? [$this->luminance(), $other->luminance()]
            : [$other->luminance(), $this->luminance()];

        return ($light + 0.05) / ($dark + 0.05);
    }

    /** Linear blend: 0 returns this colour, 1 returns $other. */
    public function mix(self $other, float $amount): self
    {
        $amount = max(0.0, min(1.0, $amount));
        $blend = fn (int $a, int $b): int => (int) round($a + ($b - $a) * $amount);

        return new self($blend($this->r, $other->r), $blend($this->g, $other->g), $blend($this->b, $other->b));
    }

    /**
     * White or near-black, whichever reads better on this colour, falling
     * back to pure black for mid-tones. On a colour like #e63946 neither white
     * (4.17:1) nor the softer ink (4.25:1) reaches text contrast, but pure
     * black (5.04:1) does. For any colour, white or black clears 4.58:1.
     */
    public function readableInk(): self
    {
        $best = self::white()->contrastWith($this) >= self::ink()->contrastWith($this) ? self::white() : self::ink();

        if ($best->contrastWith($this) >= self::TEXT_CONTRAST) {
            return $best;
        }

        $black = new self(0, 0, 0);

        return $black->contrastWith($this) > $best->contrastWith($this) ? $black : $best;
    }

    /**
     * This colour if it already reaches $minimum contrast against $background,
     * otherwise this colour pushed towards the background's ink in 10% steps
     * until it does. Keeps the brand hue where it can instead of jumping
     * straight to white or black.
     */
    public function ensureContrast(self $background, float $minimum): self
    {
        $target = $background->readableInk();

        for ($step = 0; $step <= 10; $step++) {
            $candidate = $this->mix($target, $step / 10);

            if ($candidate->contrastWith($background) >= $minimum) {
                return $candidate;
            }
        }

        return $target;
    }
}
