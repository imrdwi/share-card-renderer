<?php

namespace ShareCard\Text;

use RuntimeException;

/**
 * Measures, wraps, and fits text with GD's FreeType metrics, so layout
 * decisions use the same numbers the drawing does.
 */
final class Typesetter
{
    private const ELLIPSIS = '…';

    public function width(string $text, float $size, string $font): float
    {
        if ($text === '') {
            return 0.0;
        }

        $box = imagettfbbox($size, 0, $font, $text);

        if ($box === false) {
            throw new RuntimeException("FreeType could not measure text in {$font}");
        }

        return (float) (max($box[2], $box[4]) - min($box[0], $box[6]));
    }

    /**
     * Greedy word wrap. A single word wider than the line, such as a long URL
     * or a name without spaces, is broken between characters rather than
     * allowed to run off the card.
     *
     * @return list<string>
     */
    public function wrap(string $text, float $size, string $font, float $maxWidth): array
    {
        $lines = [];
        $line = '';

        foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $word) {
            $candidate = $line === '' ? $word : "{$line} {$word}";

            if ($this->width($candidate, $size, $font) <= $maxWidth) {
                $line = $candidate;

                continue;
            }

            if ($line !== '') {
                $lines[] = $line;
            }

            $line = $word;

            while ($this->width($line, $size, $font) > $maxWidth && mb_strlen($line) > 1) {
                [$head, $line] = $this->splitToWidth($line, $size, $font, $maxWidth);
                $lines[] = $head;
            }
        }

        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }

    /**
     * The largest size, stepping down from $maxSize, at which $text wraps into
     * $maxLines or fewer. If it still does not fit at $minSize, the text is
     * set at $minSize and the last line ends in an ellipsis.
     */
    public function fit(string $text, string $font, float $maxWidth, int $maxLines, float $maxSize, float $minSize, float $step = 2.0): FittedText
    {
        for ($size = $maxSize; $size >= $minSize; $size -= $step) {
            $lines = $this->wrap($text, $size, $font, $maxWidth);

            if (count($lines) <= $maxLines) {
                return new FittedText($lines, $size, false);
            }
        }

        $lines = $this->wrap($text, $minSize, $font, $maxWidth);
        $kept = array_slice($lines, 0, $maxLines);
        $overflow = implode(' ', array_slice($lines, $maxLines - 1));
        $kept[$maxLines - 1] = $this->ellipsise($overflow, $minSize, $font, $maxWidth, force: true);

        return new FittedText(array_values($kept), $minSize, true);
    }

    /**
     * $text cut down to fit $maxWidth, ending in an ellipsis when anything was
     * removed. With $force the ellipsis is added even if the text fits, for a
     * line that stands in for text that continues past it.
     *
     * The cut moves back to the last whole word ("clean water…", not "clean
     * wat…") unless that would leave the line less than 60% full, which
     * happens when the text is one long word.
     */
    public function ellipsise(string $text, float $size, string $font, float $maxWidth, bool $force = false): string
    {
        if (! $force && $this->width($text, $size, $font) <= $maxWidth) {
            return $text;
        }

        $chars = mb_str_split(rtrim($text));

        while ($chars !== [] && $this->width($this->withEllipsis($chars), $size, $font) > $maxWidth) {
            array_pop($chars);
        }

        $cut = implode('', $chars);
        $nextChar = mb_substr(rtrim($text), mb_strlen($cut), 1);
        $lastSpace = mb_strrpos($cut, ' ');

        // Already at a word boundary when the next character was a space.
        if ($nextChar !== ' ' && $lastSpace !== false) {
            $words = mb_str_split(mb_substr($cut, 0, $lastSpace));

            if ($this->width($this->withEllipsis($words), $size, $font) >= $maxWidth * 0.6) {
                return $this->withEllipsis($words);
            }
        }

        return $this->withEllipsis($chars);
    }

    /**
     * Vertical metrics for a size: how far glyphs rise above and fall below
     * the baseline. Measured on accented capitals and descenders, so lines set
     * with these never clip.
     *
     * @return array{ascent: float, descent: float}
     */
    public function metrics(float $size, string $font): array
    {
        $box = imagettfbbox($size, 0, $font, 'ÅÉgjpqy');

        if ($box === false) {
            throw new RuntimeException("FreeType could not measure text in {$font}");
        }

        return ['ascent' => (float) -min($box[5], $box[7]), 'descent' => (float) max($box[1], $box[3])];
    }

    /**
     * The baseline that centres this particular text's ink on $centreY.
     * Uses the text's own bounding box, so "AM" and "ag" both sit visually
     * centred in a circle or a button.
     */
    public function centredBaseline(string $text, float $size, string $font, float $centreY): float
    {
        $box = imagettfbbox($size, 0, $font, $text);

        if ($box === false) {
            throw new RuntimeException("FreeType could not measure text in {$font}");
        }

        return $centreY - (min($box[5], $box[7]) + max($box[1], $box[3])) / 2;
    }

    /**
     * Joins the characters, drops punctuation and spaces left dangling at the
     * cut, and appends the ellipsis: "Run for hope," becomes "Run for hope…".
     *
     * @param  list<string>  $chars
     */
    private function withEllipsis(array $chars): string
    {
        return rtrim(implode('', $chars), ' ,.;:-—').self::ELLIPSIS;
    }

    /**
     * @return array{0: string, 1: string} the longest head that fits, and the rest
     */
    private function splitToWidth(string $word, float $size, string $font, float $maxWidth): array
    {
        $chars = mb_str_split($word);

        for ($take = count($chars) - 1; $take > 1; $take--) {
            $head = implode('', array_slice($chars, 0, $take));

            if ($this->width($head, $size, $font) <= $maxWidth) {
                return [$head, implode('', array_slice($chars, $take))];
            }
        }

        return [$chars[0], implode('', array_slice($chars, 1))];
    }
}
