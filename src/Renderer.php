<?php

namespace ShareCard;

use GdImage;
use ShareCard\Text\StatsFitter;
use ShareCard\Text\Typesetter;

/**
 * Renders a CardData to a PNG in any Format.
 *
 * Portrait formats lay out from both ends: the header from the top, the call
 * to action and amounts from the bottom, the title panel above those, and
 * the cover image takes whatever height is left. A long title therefore
 * shrinks the image, never pushes the button off the card.
 */
final class Renderer
{
    /**
     * Per-format sizes. Type sizes are GD points; everything else is pixels.
     * Story insets keep content clear of the profile bar at the top of a story
     * and the reply bar at the bottom, which cover roughly 250px each.
     */
    private const PORTRAIT = [
        'square' => ['pad' => 60, 'inset' => 0, 'title_lines' => 2, 'title' => [40, 28], 'stats' => [36, 22], 'label' => 17, 'cause' => 20, 'avatar' => 56, 'name' => 19, 'cta' => 84, 'gap' => 32],
        'feed' => ['pad' => 64, 'inset' => 0, 'title_lines' => 3, 'title' => [44, 30], 'stats' => [40, 24], 'label' => 18, 'cause' => 21, 'avatar' => 64, 'name' => 20, 'cta' => 96, 'gap' => 40],
        'story' => ['pad' => 72, 'inset' => 250, 'title_lines' => 4, 'title' => [50, 34], 'stats' => [46, 26], 'label' => 20, 'cause' => 23, 'avatar' => 72, 'name' => 23, 'cta' => 110, 'gap' => 48],
    ];

    private const BAR_HEIGHT = 18;

    private readonly Fonts $fonts;

    private readonly Typesetter $type;

    private readonly StatsFitter $statsFitter;

    public function __construct(?Fonts $fonts = null)
    {
        $this->fonts = $fonts ?? Fonts::default();
        $this->type = new Typesetter;
        $this->statsFitter = new StatsFitter($this->type);
    }

    public function render(CardData $card, Format $format): string
    {
        return $this->draw($card, $format)->toPng();
    }

    public function draw(CardData $card, Format $format): Canvas
    {
        $canvas = new Canvas($format->width(), $format->height());
        $palette = new Palette($card->primary, $card->accent);
        $canvas->fill($palette->background);

        if ($format === Format::OpenGraph) {
            $this->drawLandscape($canvas, $card, $palette);
        } else {
            $this->drawPortrait($canvas, $card, $palette, self::PORTRAIT[$format->value]);
        }

        return $canvas;
    }

    /**
     * @param  array{pad: int, inset: int, title_lines: int, title: array{int, int}, stats: array{int, int}, label: int, cause: int, avatar: int, name: int, cta: int, gap: int}  $l
     */
    private function drawPortrait(Canvas $canvas, CardData $card, Palette $palette, array $l): void
    {
        $w = $canvas->width;
        $pad = $l['pad'];
        $inner = $w - 2 * $pad;

        $headerBottom = $this->drawCause($canvas, $card, $palette, $pad, $l['inset'] + $pad, $l['cause']);

        // From the bottom up: button, then amounts, then the title panel.
        $ctaTop = $canvas->height - $l['inset'] - $pad - $l['cta'];
        $this->drawCta($canvas, $card, $palette, $pad, $ctaTop, $inner, $l['cta']);

        $statsTop = $ctaTop - $l['gap'] - $this->statsHeight($card, $l['stats'][0], $l['label']);
        $this->drawStats($canvas, $card, $palette, $pad, $statsTop, $inner, $l['stats'], $l['label']);

        $panelPad = 36;
        $title = $this->type->fit($card->title, $this->fonts->bold, $inner - 2 * $panelPad, $l['title_lines'], $l['title'][0], $l['title'][1]);
        [$titleHeight, $advance, $ascent] = $this->blockMetrics(count($title->lines), $title->size, $this->fonts->bold);
        $panelHeight = $panelPad + $titleHeight + 28 + $l['avatar'] + $panelPad;
        $panelTop = $statsTop - $l['gap'] - $panelHeight;

        // The cover image fills what is left, tucked 48px under the panel.
        $heroTop = $headerBottom + 28;
        $heroHeight = $panelTop + 48 - $heroTop;
        if ($heroHeight >= 120) {
            $canvas->image($this->hero($card, $canvas, $inner, $heroHeight), $pad, $heroTop, $inner, $heroHeight, 28);
        }

        if ($palette->panelBorder !== null) {
            $canvas->roundedRect($pad - 2, $panelTop - 2, $inner + 4, $panelHeight + 4, 26, $palette->panelBorder);
        }
        $canvas->roundedRect($pad, $panelTop, $inner, $panelHeight, 24, $palette->panel);

        foreach ($title->lines as $i => $line) {
            $canvas->text($line, $pad + $panelPad, $panelTop + $panelPad + $ascent + $i * $advance, $title->size, $this->fonts->bold, $palette->onPanel);
        }

        $this->drawOrganiser(
            $canvas, $card, $pad + $panelPad, $panelTop + $panelPad + $titleHeight + 28 + $l['avatar'] / 2,
            $inner - 2 * $panelPad, $l['avatar'], $l['name'], $palette->avatar, $palette->onAvatar, $palette->mutedOnPanel,
        );
    }

    private function drawLandscape(Canvas $canvas, CardData $card, Palette $palette): void
    {
        [$w, $h, $pad] = [$canvas->width, $canvas->height, 56];
        $column = 600;

        // Cover image on the right, with the button floating over its foot.
        $heroX = $pad + $column + 44;
        $heroWidth = $w - $heroX - $pad;
        $heroHeight = $h - 2 * $pad;
        $canvas->image($this->hero($card, $canvas, $heroWidth, $heroHeight), $heroX, $pad, $heroWidth, $heroHeight, 24);
        $this->drawCta($canvas, $card, $palette, $heroX + 24, $pad + $heroHeight - 24 - 64, $heroWidth - 48, 64);

        $headerBottom = $this->drawCause($canvas, $card, $palette, $pad, $pad, 18);

        $title = $this->type->fit($card->title, $this->fonts->bold, $column, 3, 40, 26);
        [$titleHeight, $advance, $ascent] = $this->blockMetrics(count($title->lines), $title->size, $this->fonts->bold);
        $titleTop = $headerBottom + 26;
        foreach ($title->lines as $i => $line) {
            $canvas->text($line, $pad, $titleTop + $ascent + $i * $advance, $title->size, $this->fonts->bold, $palette->onBackground);
        }

        $this->drawOrganiser(
            $canvas, $card, $pad, $titleTop + $titleHeight + 22 + 24,
            $column, 48, 17, $palette->accent, $palette->onAccent, $palette->mutedOnBackground,
        );

        $statsTop = $h - $pad - $this->statsHeight($card, 32, 16);
        $this->drawStats($canvas, $card, $palette, $pad, $statsTop, $column, [32, 20], 16);
    }

    /** The cause name with a small accent dot; returns the y where the header ends. */
    private function drawCause(Canvas $canvas, CardData $card, Palette $palette, float $x, float $top, float $size): float
    {
        $m = $this->type->metrics($size, $this->fonts->semibold);
        $centre = $top + $m['ascent'] / 2;
        $canvas->circle($x + 8, $centre, 16, $palette->accent);

        $text = $this->type->ellipsise($card->cause, $size, $this->fonts->semibold, $canvas->width - 2 * $x - 30);
        $canvas->text($text, $x + 30, $this->type->centredBaseline($text, $size, $this->fonts->semibold, $centre), $size, $this->fonts->semibold, $palette->onBackground);

        return $top + $m['ascent'] + $m['descent'];
    }

    private function drawOrganiser(Canvas $canvas, CardData $card, float $x, float $centreY, float $maxWidth, float $diameter, float $size, Color $avatar, Color $onAvatar, Color $nameColor): void
    {
        $photo = $card->avatarPath !== null ? $this->load($card->avatarPath) : null;

        if ($photo !== null) {
            $canvas->circleImage($photo, $x + $diameter / 2, $centreY, $diameter);
        } else {
            $canvas->circle($x + $diameter / 2, $centreY, $diameter, $avatar);
            $initials = $card->initials();
            $initialSize = $diameter * 0.3;
            $canvas->text(
                $initials,
                $x + ($diameter - $this->type->width($initials, $initialSize, $this->fonts->bold)) / 2,
                $this->type->centredBaseline($initials, $initialSize, $this->fonts->bold, $centreY),
                $initialSize, $this->fonts->bold, $onAvatar,
            );
        }

        $name = $this->type->ellipsise($card->organiser, $size, $this->fonts->semibold, $maxWidth - $diameter - 18);
        $canvas->text($name, $x + $diameter + 18, $this->type->centredBaseline($name, $size, $this->fonts->semibold, $centreY), $size, $this->fonts->semibold, $nameColor);
    }

    /**
     * Raised and goal amounts with their labels, then the progress bar, then,
     * on a stretch goal, where the original goal was.
     *
     * @param  array{int, int}  $sizes  largest and smallest size for the amounts
     */
    private function drawStats(Canvas $canvas, CardData $card, Palette $palette, float $x, float $top, float $width, array $sizes, float $labelSize): void
    {
        $progress = $card->progress();
        $line = $this->statsFitter->fit($card->raised, $progress->target, $card->currency, $this->fonts->bold, $width, $sizes[0], $sizes[1]);
        $amount = $this->type->metrics($sizes[0], $this->fonts->bold);
        $label = $this->type->metrics($labelSize, $this->fonts->regular);
        $right = $x + $width;

        // Amounts share a baseline at the largest size's ascent, so a shrunk
        // amount sits on the same line instead of floating up.
        $baseline = $top + $amount['ascent'];
        $canvas->text($line->raised, $x, $baseline, $line->size, $this->fonts->bold, $palette->onBackground);
        if ($line->goal !== null) {
            $canvas->text($line->goal, $right - $this->type->width($line->goal, $line->size, $this->fonts->bold), $baseline, $line->size, $this->fonts->bold, $palette->onBackground);
        }

        $labelBaseline = $baseline + $amount['descent'] + 6 + $label['ascent'];
        $canvas->text('raised', $x, $labelBaseline, $labelSize, $this->fonts->regular, $palette->mutedOnBackground);
        if ($line->goal !== null) {
            $goalLabel = $progress->isStretching() ? 'stretch goal' : 'goal';
            $canvas->text($goalLabel, $right - $this->type->width($goalLabel, $labelSize, $this->fonts->regular), $labelBaseline, $labelSize, $this->fonts->regular, $palette->mutedOnBackground);
        }

        if (! $progress->hasBar()) {
            return;
        }

        $barTop = $labelBaseline + $label['descent'] + 18;
        $canvas->roundedRect($x, $barTop, $width, self::BAR_HEIGHT, self::BAR_HEIGHT / 2, $palette->track);
        if ($progress->fraction > 0) {
            // Never narrower than the bar is tall, or a small amount draws as a sliver.
            $canvas->roundedRect($x, $barTop, max(self::BAR_HEIGHT, $width * $progress->fraction), self::BAR_HEIGHT, self::BAR_HEIGHT / 2, $palette->accent);
        }

        if ($progress->isStretching() && $card->goal !== null) {
            $markerX = $x + $width * (float) $progress->originalGoalAt;
            $canvas->circle($markerX, $barTop + self::BAR_HEIGHT / 2, self::BAR_HEIGHT + 8, $palette->onBackground);
            $canvas->circle($markerX, $barTop + self::BAR_HEIGHT / 2, self::BAR_HEIGHT - 6, $palette->background);

            $note = 'Original goal '.Money::format($card->goal, $card->currency);
            $canvas->text($note, $right - $this->type->width($note, $labelSize, $this->fonts->regular), $barTop + self::BAR_HEIGHT + 12 + $label['ascent'], $labelSize, $this->fonts->regular, $palette->mutedOnBackground);
        }
    }

    /** Must match the vertical space drawStats uses. */
    private function statsHeight(CardData $card, float $amountSize, float $labelSize): float
    {
        $progress = $card->progress();
        $amount = $this->type->metrics($amountSize, $this->fonts->bold);
        $label = $this->type->metrics($labelSize, $this->fonts->regular);
        $labelHeight = $label['ascent'] + $label['descent'];

        $height = $amount['ascent'] + $amount['descent'] + 6 + $labelHeight;
        if ($progress->hasBar()) {
            $height += 18 + self::BAR_HEIGHT;
        }
        if ($progress->isStretching()) {
            $height += 12 + $labelHeight;
        }

        return $height;
    }

    private function drawCta(Canvas $canvas, CardData $card, Palette $palette, float $x, float $top, float $width, float $height): void
    {
        $canvas->roundedRect($x, $top, $width, $height, $height / 2, $palette->accent);

        $size = $height * 0.3;
        $label = $this->type->ellipsise($card->cta, $size, $this->fonts->bold, $width - $height);
        $canvas->text(
            $label,
            $x + ($width - $this->type->width($label, $size, $this->fonts->bold)) / 2,
            $this->type->centredBaseline($label, $size, $this->fonts->bold, $top + $height / 2),
            $size, $this->fonts->bold, $palette->onAccent,
        );
    }

    /**
     * Height of $lines lines of text, the distance between baselines, and the
     * first line's ascent.
     *
     * @return array{float, float, float}
     */
    private function blockMetrics(int $lines, float $size, string $font): array
    {
        $m = $this->type->metrics($size, $font);
        // Ascent and descent are measured on accented capitals and descenders,
        // which already leave room between lines; tighten slightly.
        $advance = ($m['ascent'] + $m['descent']) * 0.9;

        return [$m['ascent'] + $m['descent'] + ($lines - 1) * $advance, $advance, $m['ascent']];
    }

    private function hero(CardData $card, Canvas $canvas, float $width, float $height): GdImage
    {
        $photo = $card->heroPath !== null ? $this->load($card->heroPath) : null;

        return $photo ?? Pattern::draw(
            (int) round($width * $canvas->scale()),
            (int) round($height * $canvas->scale()),
            $card->primary,
            $card->accent,
            $card->title,
        );
    }

    /**
     * A local image, or null if it is missing or not an image GD can read, in
     * which case the card falls back to a pattern or initials instead of
     * failing. Only local paths: fetching URLs belongs in the caller, behind
     * its own timeouts and allow-list.
     */
    private function load(string $path): ?GdImage
    {
        if (! is_file($path)) {
            return null;
        }

        $bytes = file_get_contents($path);
        $image = $bytes === false ? false : @imagecreatefromstring($bytes);

        return $image === false ? null : $image;
    }
}
