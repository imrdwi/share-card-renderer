<?php

namespace ShareCard\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ShareCard\Money;

class MoneyTest extends TestCase
{
    public function test_it_shows_whole_units_with_thousands_separators(): void
    {
        $this->assertSame('$1,450', Money::format(1_450_00, '$'));
        $this->assertSame('NZ$0', Money::format(0, 'NZ$'));
        // Cents are dropped, never rounded up into a dollar not yet raised.
        $this->assertSame('$9', Money::format(9_99, '$'));
    }

    #[DataProvider('compactAmounts')]
    public function test_compact_amounts(int $minor, string $expected): void
    {
        $this->assertSame($expected, Money::compact($minor, '$'));
    }

    /** @return array<string, array{int, string}> */
    public static function compactAmounts(): array
    {
        return [
            'below ten thousand stays full' => [9_999_00, '$9,999'],
            'thousands' => [12_500_00, '$12.5K'],
            'whole thousands drop the .0' => [250_000_00, '$250K'],
            'millions' => [123_456_789_00, '$123.4M'],
            'rounds down, never up' => [1_999_999_00, '$1.9M'],
            'billions' => [2_500_000_000_00, '$2.5B'],
        ];
    }
}
