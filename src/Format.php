<?php

namespace ShareCard;

/** The image sizes a card is rendered at, one per place it gets shared. */
enum Format: string
{
    /** Link previews: Facebook, LinkedIn, X, Slack, iMessage. */
    case OpenGraph = 'og';

    /** Square posts, and the safe fallback when a platform crops unpredictably. */
    case Square = 'square';

    /** Instagram feed portrait, 4:5. */
    case Feed = 'feed';

    /** Instagram and Facebook Stories, 9:16. */
    case Story = 'story';

    public function width(): int
    {
        return match ($this) {
            self::OpenGraph => 1200,
            default => 1080,
        };
    }

    public function height(): int
    {
        return match ($this) {
            self::OpenGraph => 630,
            self::Square => 1080,
            self::Feed => 1350,
            self::Story => 1920,
        };
    }
}
