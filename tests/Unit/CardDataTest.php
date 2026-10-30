<?php

namespace ShareCard\Tests\Unit;

use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use ShareCard\CardData;

class CardDataTest extends TestCase
{
    public function test_it_collapses_whitespace_and_strips_control_characters(): void
    {
        $card = new CardData(title: "  Run\n\tfor\x07 Hope  ", organiser: 'Maya', cause: 'Trust', raised: 0);

        $this->assertSame('Run for Hope', $card->title);
    }

    public function test_initials_use_the_first_and_last_names(): void
    {
        $this->assertSame('AM', $this->card('Alexandra Jane Montgomery')->initials());
        $this->assertSame('T', $this->card('Tom')->initials());
        $this->assertSame('ØK', $this->card('øystein karlsen')->initials());
    }

    public function test_a_stretch_goal_must_be_larger_than_the_goal(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CardData(title: 'Run', organiser: 'Maya', cause: 'Trust', raised: 0, goal: 1_000_00, stretchGoal: 1_000_00);
    }

    public function test_a_stretch_goal_needs_a_goal(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CardData(title: 'Run', organiser: 'Maya', cause: 'Trust', raised: 0, stretchGoal: 1_000_00);
    }

    public function test_a_card_needs_a_title(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new CardData(title: "  \n ", organiser: 'Maya', cause: 'Trust', raised: 0);
    }

    private function card(string $organiser): CardData
    {
        return new CardData(title: 'Run', organiser: $organiser, cause: 'Trust', raised: 0);
    }
}
