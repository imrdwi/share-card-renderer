<?php

namespace ShareCard;

/**
 * What the progress bar shows. Once the original goal is reached and the
 * fundraiser has set a stretch goal, the bar measures against the stretch
 * goal and marks where the original goal sits on it.
 */
final readonly class Progress
{
    private function __construct(
        /** The amount the bar measures against, or null when there is no goal and no bar. */
        public ?int $target,
        /** How full the bar is, 0 to 1. */
        public float $fraction,
        /** Where the original goal sits on a stretch-goal bar, 0 to 1. */
        public ?float $originalGoalAt,
    ) {}

    public static function for(int $raised, ?int $goal, ?int $stretchGoal): self
    {
        if ($goal === null) {
            return new self(null, 0.0, null);
        }

        // A stretch goal only takes over once the original goal is met; before
        // that the card must look exactly like one without a stretch goal.
        if ($stretchGoal !== null && $raised >= $goal) {
            return new self($stretchGoal, min(1.0, $raised / $stretchGoal), $goal / $stretchGoal);
        }

        return new self($goal, min(1.0, $raised / $goal), null);
    }

    public function hasBar(): bool
    {
        return $this->target !== null;
    }

    public function isStretching(): bool
    {
        return $this->originalGoalAt !== null;
    }
}
