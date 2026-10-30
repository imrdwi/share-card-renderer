<?php

namespace ShareCard;

/**
 * Amounts are integers in minor units (cents), so no float ever touches
 * money. Cards show whole units: "$1,450", never "$1,450.00".
 */
final class Money
{
    public static function format(int $minor, string $symbol): string
    {
        return $symbol.number_format(intdiv($minor, 100));
    }

    /**
     * Short form for when the full amount does not fit: "$12.5K", "$1.2M".
     * Below ten thousand the full amount is already short enough.
     */
    public static function compact(int $minor, string $symbol): string
    {
        $units = intdiv($minor, 100);

        foreach ([1_000_000_000 => 'B', 1_000_000 => 'M', 10_000 => 'K'] as $threshold => $suffix) {
            if ($units >= $threshold) {
                $divisor = $suffix === 'K' ? 1_000 : $threshold;
                // Round down, so a card never claims more than was raised.
                $value = floor($units / $divisor * 10) / 10;

                return $symbol.rtrim(rtrim(number_format($value, 1), '0'), '.').$suffix;
            }
        }

        return self::format($minor, $symbol);
    }
}
