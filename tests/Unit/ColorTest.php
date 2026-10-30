<?php

namespace ShareCard\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ShareCard\Color;

class ColorTest extends TestCase
{
    public function test_it_parses_long_and_short_hex(): void
    {
        $this->assertSame('#1e2a5a', Color::fromHex('#1E2A5A')->hex());
        $this->assertSame('#ffcc00', Color::fromHex('fc0')->hex());
    }

    public function test_it_rejects_anything_that_is_not_a_hex_colour(): void
    {
        $this->expectException(InvalidArgumentException::class);

        Color::fromHex('red');
    }

    public function test_contrast_matches_the_wcag_reference_values(): void
    {
        $this->assertEqualsWithDelta(21.0, Color::white()->contrastWith(new Color(0, 0, 0)), 0.01);
        // #767676 is the classic "just passes AA on white" grey.
        $this->assertEqualsWithDelta(4.54, Color::fromHex('#767676')->contrastWith(Color::white()), 0.01);
    }

    #[DataProvider('backgrounds')]
    public function test_readable_ink_always_reaches_text_contrast(string $background): void
    {
        $bg = Color::fromHex($background);

        $this->assertGreaterThanOrEqual(Color::TEXT_CONTRAST, $bg->readableInk()->contrastWith($bg));
    }

    /** @return array<string, array{string}> */
    public static function backgrounds(): array
    {
        return ['navy' => ['#1e2a5a'], 'cream' => ['#f7f3e3'], 'yellow' => ['#ffe600'], 'mid grey' => ['#777777'], 'red' => ['#e63946']];
    }

    public function test_a_colour_that_already_has_enough_contrast_is_left_alone(): void
    {
        $orange = Color::fromHex('#fca311');

        $this->assertSame('#fca311', $orange->ensureContrast(Color::fromHex('#14213d'), Color::GRAPHIC_CONTRAST)->hex());
    }

    public function test_a_colour_without_enough_contrast_is_pushed_towards_the_backgrounds_ink(): void
    {
        $cream = Color::fromHex('#f7f3e3');
        $adjusted = Color::fromHex('#ffe600')->ensureContrast($cream, Color::GRAPHIC_CONTRAST);

        $this->assertGreaterThanOrEqual(Color::GRAPHIC_CONTRAST, $adjusted->contrastWith($cream));
        // Still recognisably the brand colour: darkened, not replaced with black.
        $this->assertNotSame(Color::ink()->hex(), $adjusted->hex());
    }
}
