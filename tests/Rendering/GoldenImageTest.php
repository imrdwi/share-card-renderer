<?php

namespace ShareCard\Tests\Rendering;

use GdImage;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ShareCard\CardData;
use ShareCard\Format;
use ShareCard\Renderer;

/**
 * Renders every example card in every format and compares it with the
 * committed image in docs/examples, the same images the README shows.
 *
 * GD's text comes from the system FreeType, so the golden images are only
 * comparable inside the project's Docker image. To accept an intended change:
 *
 *     docker compose run --rm -e UPDATE_GOLDEN=1 app vendor/bin/phpunit
 *
 * then review the changed PNGs in the diff before committing them.
 */
class GoldenImageTest extends TestCase
{
    /**
     * Up to 0.001% of pixels, about a dozen on a 1080x1080 card. Inside the
     * pinned image rendering is deterministic and unchanged cards differ by
     * exactly zero; the allowance is only for a stray pixel. One changed
     * glyph moves several hundred pixels, so a text change still fails.
     */
    private const MAX_DIFF = 0.00001;

    #[DataProvider('cards')]
    public function test_the_card_matches_its_golden_image(string $name, CardData $card, Format $format): void
    {
        $golden = dirname(__DIR__, 2)."/docs/examples/{$name}-{$format->value}.png";
        $png = (new Renderer)->render($card, $format);

        if (getenv('UPDATE_GOLDEN') === '1') {
            file_put_contents($golden, $png);
            $this->addToAssertionCount(1);

            return;
        }

        $this->assertFileExists($golden, 'No golden image yet. Run with UPDATE_GOLDEN=1 to create it.');

        $actual = $this->decode($png);
        $expected = $this->decode((string) file_get_contents($golden));

        $this->assertSame([$format->width(), $format->height()], [imagesx($actual), imagesy($actual)]);

        $diff = ImageDiff::ratio($actual, $expected);
        if ($diff > self::MAX_DIFF) {
            $failures = dirname(__DIR__).'/_failures';
            @mkdir($failures, 0777, true);
            file_put_contents("{$failures}/{$name}-{$format->value}.png", $png);
            imagepng(ImageDiff::highlight($actual, $expected), "{$failures}/{$name}-{$format->value}.diff.png");
        }

        $this->assertLessThanOrEqual(self::MAX_DIFF, $diff, sprintf(
            '%.4f%% of pixels differ from %s. The render and a magenta diff are in tests/_failures.',
            $diff * 100,
            basename($golden),
        ));
    }

    /** @return iterable<string, array{string, CardData, Format}> */
    public static function cards(): iterable
    {
        /** @var array<string, CardData> $cards */
        $cards = require dirname(__DIR__, 2).'/examples/cards.php';

        foreach ($cards as $name => $card) {
            foreach (Format::cases() as $format) {
                yield "{$name} {$format->value}" => [$name, $card, $format];
            }
        }
    }

    private function decode(string $png): GdImage
    {
        $image = imagecreatefromstring($png);
        $this->assertNotFalse($image, 'Not a readable PNG.');

        return $image;
    }
}
