<?php

namespace ShareCard\Text;

use ShareCard\Money;

/**
 * Fits "raised" on the left and "goal" on the right of one line.
 *
 * Amounts are the point of the card, so the fallbacks run from least to most
 * information lost:
 *
 * 1. Full amounts, shrinking from the largest size to the smallest.
 * 2. Compact amounts ("$1.2M"), shrinking the same way.
 * 3. Raised alone, full then compact. The goal goes before the raised
 *    amount does, because the bar still shows progress without it.
 */
final class StatsFitter
{
    public function __construct(private readonly Typesetter $typesetter) {}

    public function fit(int $raised, ?int $goal, string $currency, string $font, float $maxWidth, float $maxSize, float $minSize, float $step = 2.0): StatsLine
    {
        $attempts = [];

        if ($goal !== null) {
            $attempts[] = [Money::format($raised, $currency), Money::format($goal, $currency)];
            $attempts[] = [Money::compact($raised, $currency), Money::compact($goal, $currency)];
        }

        $attempts[] = [Money::format($raised, $currency), null];
        $attempts[] = [Money::compact($raised, $currency), null];

        foreach ($attempts as [$raisedText, $goalText]) {
            for ($size = $maxSize; $size >= $minSize; $size -= $step) {
                if ($this->width($raisedText, $goalText, $size, $font) <= $maxWidth) {
                    return new StatsLine($raisedText, $goalText, $size);
                }
            }
        }

        // Nothing fits: an absurd amount on a tiny card. Show it small and let it run.
        return new StatsLine(Money::compact($raised, $currency), null, $minSize);
    }

    /** Both amounts plus a gap between them of one and a half times the type size. */
    private function width(string $raised, ?string $goal, float $size, string $font): float
    {
        $width = $this->typesetter->width($raised, $size, $font);

        return $goal === null ? $width : $width + $size * 1.5 + $this->typesetter->width($goal, $size, $font);
    }
}
