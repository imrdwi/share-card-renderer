<?php

namespace ShareCard;

use InvalidArgumentException;

/** Paths to the TrueType files a card is set in. GD needs static fonts, not variable ones. */
final readonly class Fonts
{
    public function __construct(
        public string $regular,
        public string $semibold,
        public string $bold,
    ) {
        foreach ([$regular, $semibold, $bold] as $path) {
            if (! is_file($path)) {
                throw new InvalidArgumentException("Font not found: {$path}");
            }
        }
    }

    /** IBM Plex Sans, bundled under the SIL Open Font License. */
    public static function default(): self
    {
        $dir = dirname(__DIR__).'/resources/fonts';

        return new self("{$dir}/IBMPlexSans-Regular.ttf", "{$dir}/IBMPlexSans-SemiBold.ttf", "{$dir}/IBMPlexSans-Bold.ttf");
    }
}
