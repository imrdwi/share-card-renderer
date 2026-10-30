<?php

namespace ShareCard\Tests\Unit;

use PHPUnit\Framework\TestCase;
use ShareCard\Progress;

class ProgressTest extends TestCase
{
    public function test_without_a_goal_there_is_no_bar(): void
    {
        $this->assertFalse(Progress::for(500_00, null, null)->hasBar());
    }

    public function test_below_the_goal_the_bar_measures_against_the_goal(): void
    {
        $progress = Progress::for(250_00, 1_000_00, null);

        $this->assertSame(1_000_00, $progress->target);
        $this->assertSame(0.25, $progress->fraction);
        $this->assertFalse($progress->isStretching());
    }

    public function test_a_stretch_goal_is_ignored_until_the_original_goal_is_met(): void
    {
        $progress = Progress::for(400_00, 1_000_00, 2_500_00);

        $this->assertSame(1_000_00, $progress->target);
        $this->assertFalse($progress->isStretching());
    }

    public function test_once_the_goal_is_met_the_bar_measures_against_the_stretch_goal(): void
    {
        $progress = Progress::for(1_800_00, 1_000_00, 2_500_00);

        $this->assertSame(2_500_00, $progress->target);
        $this->assertSame(0.72, $progress->fraction);
        $this->assertSame(0.4, $progress->originalGoalAt);
    }

    public function test_the_bar_never_overfills(): void
    {
        $this->assertSame(1.0, Progress::for(5_000_00, 1_000_00, null)->fraction);
        $this->assertSame(1.0, Progress::for(9_000_00, 1_000_00, 2_500_00)->fraction);
    }
}
