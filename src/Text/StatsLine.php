<?php

namespace ShareCard\Text;

final readonly class StatsLine
{
    public function __construct(
        public string $raised,
        /** Null when the goal was dropped to make the raised amount fit. */
        public ?string $goal,
        public float $size,
    ) {}
}
