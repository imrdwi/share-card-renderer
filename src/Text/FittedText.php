<?php

namespace ShareCard\Text;

final readonly class FittedText
{
    /**
     * @param  list<string>  $lines
     */
    public function __construct(
        public array $lines,
        public float $size,
        /** True when the text did not fit even at the smallest size and was cut with an ellipsis. */
        public bool $truncated,
    ) {}
}
