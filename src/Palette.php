<?php

namespace ShareCard;

/**
 * Every colour on a card, derived from the two brand colours a campaign
 * picks. Campaigns choose colours for their logo, not for legibility, so
 * each derived colour is checked against what it sits on and adjusted until
 * it meets WCAG contrast.
 */
final readonly class Palette
{
    public Color $background;

    public Color $onBackground;

    public Color $mutedOnBackground;

    /** The brand accent, darkened or lightened if needed to stand out from the background. */
    public Color $accent;

    public Color $onAccent;

    public Color $track;

    public Color $panel;

    /** Drawn only when the background is so pale a white panel would vanish into it. */
    public ?Color $panelBorder;

    public Color $onPanel;

    public Color $mutedOnPanel;

    public Color $avatar;

    public Color $onAvatar;

    public function __construct(Color $primary, Color $accent)
    {
        $this->background = $primary;
        $this->onBackground = $primary->readableInk();
        $this->mutedOnBackground = $this->onBackground->mix($primary, 0.3)->ensureContrast($primary, Color::TEXT_CONTRAST);

        $this->accent = $accent->ensureContrast($primary, Color::GRAPHIC_CONTRAST);
        $this->onAccent = $this->accent->readableInk();
        $this->track = $primary->mix($this->onBackground, 0.22);

        $this->panel = Color::white();
        $this->panelBorder = $this->panel->contrastWith($primary) < 1.5 ? $primary->mix(Color::ink(), 0.18) : null;
        $this->onPanel = Color::ink();
        $this->mutedOnPanel = Color::ink()->mix($this->panel, 0.35)->ensureContrast($this->panel, Color::TEXT_CONTRAST);

        $this->avatar = $primary->ensureContrast($this->panel, Color::GRAPHIC_CONTRAST);
        $this->onAvatar = $this->avatar->readableInk();
    }
}
