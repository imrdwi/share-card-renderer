<?php

/*
 * Renders every example card in every format into docs/examples, plus the
 * README images. Run inside Docker so the output matches the golden images:
 *
 *     docker compose run --rm app composer examples
 */

use ShareCard\CardData;
use ShareCard\Format;
use ShareCard\Renderer;

require dirname(__DIR__).'/vendor/autoload.php';

/** @var array<string, CardData> $cards */
$cards = require dirname(__DIR__).'/examples/cards.php';
$out = dirname(__DIR__).'/docs/examples';
$renderer = new Renderer;

foreach ($cards as $name => $card) {
    foreach (Format::cases() as $format) {
        file_put_contents("{$out}/{$name}-{$format->value}.png", $renderer->render($card, $format));
    }
}

echo 'Rendered '.count($cards) * count(Format::cases())." images into docs/examples\n";
