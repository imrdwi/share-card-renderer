<?php

namespace ShareCard\Tests\Rendering;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ShareCard\CardData;
use ShareCard\Format;
use ShareCard\Renderer;

class RendererTest extends TestCase
{
    #[DataProvider('formats')]
    public function test_a_missing_photo_falls_back_instead_of_failing(Format $format): void
    {
        $card = new CardData(
            title: 'Run for Clean Rivers',
            organiser: 'Maya Hartono',
            cause: 'Riverkeepers Trust',
            raised: 100_00,
            goal: 1_000_00,
            heroPath: '/nonexistent/hero.jpg',
            avatarPath: __FILE__, // a file, but not an image
        );

        $image = imagecreatefromstring((new Renderer)->render($card, $format));

        $this->assertNotFalse($image);
        $this->assertSame([$format->width(), $format->height()], [imagesx($image), imagesy($image)]);
    }

    /** @return array<string, array{Format}> */
    public static function formats(): array
    {
        return array_combine(
            array_map(fn (Format $f): string => $f->value, Format::cases()),
            array_map(fn (Format $f): array => [$f], Format::cases()),
        );
    }
}
