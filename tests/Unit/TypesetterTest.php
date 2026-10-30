<?php

namespace ShareCard\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ShareCard\Fonts;
use ShareCard\Text\Typesetter;

class TypesetterTest extends TestCase
{
    private Typesetter $type;

    private string $font;

    protected function setUp(): void
    {
        $this->type = new Typesetter;
        $this->font = Fonts::default()->bold;
    }

    public function test_every_wrapped_line_fits_the_width(): void
    {
        $lines = $this->type->wrap('The quick brown fox jumps over the lazy dog again and again', 30, $this->font, 400);

        $this->assertGreaterThan(1, count($lines));
        foreach ($lines as $line) {
            $this->assertLessThanOrEqual(400, $this->type->width($line, 30, $this->font));
        }
    }

    public function test_a_word_wider_than_the_line_is_broken_instead_of_overflowing(): void
    {
        $lines = $this->type->wrap('https://example.org/an/extremely/long/campaign/link/without/spaces', 30, $this->font, 300);

        foreach ($lines as $line) {
            $this->assertLessThanOrEqual(300, $this->type->width($line, 30, $this->font));
        }
        $this->assertSame('https://example.org/an/extremely/long/campaign/link/without/spaces', implode('', $lines));
    }

    public function test_fit_shrinks_text_before_truncating_it(): void
    {
        $fitted = $this->type->fit('Run for Clean Rivers 2026, all the way from the hills', $this->font, 500, 2, 40, 20);

        $this->assertLessThan(40, $fitted->size);
        $this->assertLessThanOrEqual(2, count($fitted->lines));
        $this->assertFalse($fitted->truncated);
    }

    public function test_text_that_cannot_fit_is_cut_with_an_ellipsis_at_the_smallest_size(): void
    {
        $fitted = $this->type->fit(str_repeat('fundraising for the river ', 20), $this->font, 500, 2, 40, 28);

        $this->assertTrue($fitted->truncated);
        $this->assertSame(28.0, $fitted->size);
        $this->assertCount(2, $fitted->lines);
        $this->assertStringEndsWith('…', $fitted->lines[1]);
        $this->assertLessThanOrEqual(500, $this->type->width($fitted->lines[1], 28, $this->font));
    }

    public function test_ellipsis_does_not_leave_dangling_punctuation(): void
    {
        $cut = $this->type->ellipsise('Clean rivers, clean seas, clean everything', 30, $this->font, $this->type->width('Clean rivers, cl', 30, $this->font));

        $this->assertSame('Clean rivers…', $cut);
    }

    public function test_ellipsis_cuts_at_the_last_whole_word(): void
    {
        $width = $this->type->width('fund clean water projects in rur', 30, $this->font);

        $this->assertSame('fund clean water projects in…', $this->type->ellipsise('fund clean water projects in rural villages', 30, $this->font, $width));
    }

    public function test_one_long_word_is_cut_between_characters_rather_than_left_nearly_empty(): void
    {
        $width = $this->type->width('Go Kristiansen-Okonk', 30, $this->font);
        $cut = $this->type->ellipsise('Go Kristiansen-Okonkwo-Hartono', 30, $this->font, $width);

        // Not "Go…": backing up to the space would leave the line nearly empty.
        $this->assertStringStartsWith('Go Kristiansen-Ok', $cut);
        $this->assertStringEndsWith('…', $cut);
        $this->assertLessThanOrEqual($width, $this->type->width($cut, 30, $this->font));
    }

    public function test_text_that_fits_is_returned_unchanged(): void
    {
        $this->assertSame('Donate', $this->type->ellipsise('Donate', 30, $this->font, 500));
    }
}
