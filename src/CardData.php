<?php

namespace ShareCard;

use InvalidArgumentException;

/** Everything a card shows. Amounts are in minor units (cents). */
final readonly class CardData
{
    public string $title;

    public string $organiser;

    public string $cause;

    public Color $primary;

    public Color $accent;

    public function __construct(
        string $title,
        string $organiser,
        string $cause,
        public int $raised,
        public ?int $goal = null,
        public ?int $stretchGoal = null,
        public string $currency = '$',
        string $primary = '#1e2a5a',
        string $accent = '#f4b942',
        public string $cta = 'Donate',
        /** Path to a cover photo. Without one the card draws a pattern from the brand colours. */
        public ?string $heroPath = null,
        /** Path to the organiser's photo. Without one the card shows their initials. */
        public ?string $avatarPath = null,
    ) {
        $this->title = self::clean($title);
        $this->organiser = self::clean($organiser);
        $this->cause = self::clean($cause);
        $this->primary = Color::fromHex($primary);
        $this->accent = Color::fromHex($accent);

        if ($this->title === '') {
            throw new InvalidArgumentException('A card needs a title.');
        }
        if ($raised < 0) {
            throw new InvalidArgumentException('The raised amount cannot be negative.');
        }
        if ($goal !== null && $goal <= 0) {
            throw new InvalidArgumentException('A goal must be greater than zero.');
        }
        if ($stretchGoal !== null && ($goal === null || $stretchGoal <= $goal)) {
            throw new InvalidArgumentException('A stretch goal needs a goal, and must be larger than it.');
        }
    }

    public function progress(): Progress
    {
        return Progress::for($this->raised, $this->goal, $this->stretchGoal);
    }

    /** "Alexandra Montgomery" becomes "AM"; a single name gives one letter. */
    public function initials(): string
    {
        $words = preg_split('/\s+/u', $this->organiser, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $picked = count($words) > 1 ? [$words[0], $words[count($words) - 1]] : $words;

        return mb_strtoupper(implode('', array_map(fn (string $word): string => mb_substr($word, 0, 1), $picked)));
    }

    /**
     * User-entered text arrives with line breaks, tabs, and the odd control
     * character. A card has no room for any of them.
     */
    private static function clean(string $text): string
    {
        $text = preg_replace('/[\x00-\x1F\x7F]/u', ' ', $text) ?? '';

        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }
}
