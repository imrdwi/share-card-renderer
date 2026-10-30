<?php

namespace ShareCard\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ShareCard\Fonts;
use ShareCard\Text\StatsFitter;
use ShareCard\Text\Typesetter;

/**
 * Each width is measured, not guessed: the tests sit one pixel either side
 * of the boundary where the fitter should change strategy.
 */
class StatsFitterTest extends TestCase
{
    private const RAISED = 123_456_789_00;

    private const GOAL = 250_000_000_00;

    private Typesetter $type;

    private StatsFitter $fitter;

    private string $font;

    protected function setUp(): void
    {
        $this->type = new Typesetter;
        $this->fitter = new StatsFitter($this->type);
        $this->font = Fonts::default()->bold;
    }

    public function test_amounts_that_fit_are_shown_in_full_at_the_largest_size(): void
    {
        $line = $this->fitter->fit(1_450_00, 2_500_00, '$', $this->font, 900, 40, 24);

        $this->assertSame(['$1,450', '$2,500', 40.0], [$line->raised, $line->goal, $line->size]);
    }

    public function test_long_amounts_shrink_before_anything_else_changes(): void
    {
        $width = $this->pair('A$123,456,789', 'A$250,000,000', 30);

        $line = $this->fitter->fit(self::RAISED, self::GOAL, 'A$', $this->font, $width, 40, 24);

        $this->assertSame(['A$123,456,789', 'A$250,000,000', 30.0], [$line->raised, $line->goal, $line->size]);
    }

    public function test_amounts_switch_to_compact_form_once_shrinking_is_not_enough(): void
    {
        $width = $this->pair('A$123,456,789', 'A$250,000,000', 24) - 1;

        $line = $this->fitter->fit(self::RAISED, self::GOAL, 'A$', $this->font, $width, 40, 24);

        $this->assertSame(['A$123.4M', 'A$250M'], [$line->raised, $line->goal]);
    }

    public function test_the_goal_is_dropped_before_the_raised_amount_is_shortened(): void
    {
        $width = $this->pair('A$123.4M', 'A$250M', 24) - 1;
        $this->assertGreaterThanOrEqual($this->type->width('A$123,456,789', 24, $this->font), $width, 'Precondition: the full raised amount fits alone.');

        $line = $this->fitter->fit(self::RAISED, self::GOAL, 'A$', $this->font, $width, 40, 24);

        $this->assertNull($line->goal);
        $this->assertSame('A$123,456,789', $line->raised);
    }

    /** Width of both amounts on one line, matching the fitter's 1.5em gap. */
    private function pair(string $raised, string $goal, float $size): float
    {
        return $this->type->width($raised, $size, $this->font) + $size * 1.5 + $this->type->width($goal, $size, $this->font);
    }
}
