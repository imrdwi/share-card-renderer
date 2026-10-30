# Share card renderer

Renders the image a fundraising page shows when it is shared: a link preview for Facebook, LinkedIn, and Slack, a square post, an Instagram feed post, and an Instagram Story, all from one set of campaign data. Plain PHP and GD, no browser, no external service.

<p>
  <img src="docs/examples/stretch-active-og.png" width="100%" alt="Open Graph card: Shave for the Seals, $1,800 raised of a $2,500 stretch goal">
</p>
<p>
  <img src="docs/examples/stretch-active-square.png" width="32%" alt="Square card">
  <img src="docs/examples/stretch-active-feed.png" width="32%" alt="Instagram feed card">
  <img src="docs/examples/stretch-active-story.png" width="32%" alt="Instagram Story card">
</p>

Every campaign, name, and image here is fictional. The cover images are generated from each campaign's colours, so the repository contains no photos.

## The problem

Fundraisers type their own titles and names, pick their own brand colours, and raise anything from $0 to hundreds of millions. A share card has a fixed canvas and one chance to look right in someone's feed. The renderer has to survive all of these without anyone checking the result:

| Input | What the card does |
|---|---|
| A title too long for the panel | Shrinks the type step by step, then cuts at the last whole word with an ellipsis |
| An organiser name with no spaces | Breaks between characters instead of running off the card |
| Amounts too wide for one line | Shrinks them, then switches to compact form (`A$123.4M`), and only then drops the goal |
| No goal, or $0 raised | Shows the raised amount alone, with no empty progress bar |
| Goal met, stretch goal set | Measures against the stretch goal and marks where the original goal was |
| Brand colours with poor contrast | Adjusts text, bar, and button colours until they meet WCAG contrast |
| A missing or corrupt photo | Falls back to the generated pattern or to the organiser's initials |

<p>
  <img src="docs/examples/long-title-square.png" width="32%" alt="A very long title, shrunk and cut at a word">
  <img src="docs/examples/huge-amounts-square.png" width="32%" alt="Nine-figure amounts fitted on one line">
  <img src="docs/examples/pale-brand-square.png" width="32%" alt="A pale brand colour with darkened accent and dark text">
</p>

## How it works

**Layout from both ends.** Portrait cards place the header from the top and the button, amounts, and title panel from the bottom. The cover image gets whatever height is left. A long title therefore shrinks the image; it never pushes the button off the card ([`Renderer`](src/Renderer.php)).

**Fitting in order of information lost.** [`StatsFitter`](src/Text/StatsFitter.php) tries full amounts at every size, then compact amounts, then the raised amount alone. The goal is dropped before the raised amount is shortened, because the bar still shows progress without it. [`Typesetter`](src/Text/Typesetter.php) does the same for titles: shrink first, truncate last.

**Contrast from the colours, not the designer.** [`Palette`](src/Palette.php) derives every colour from the campaign's two brand colours and checks each one against what it sits on. Text gets 4.5:1 and the bar and button get 3:1, the WCAG minimums. A colour that falls short is moved towards black or white in 10% steps, so it stays recognisably on-brand. On mid-tones like `#e63946`, neither white (4.17:1) nor a soft near-black (4.25:1) reaches 4.5:1 for text, so the label falls back to pure black (5.04:1). A unit test found that case.

**Anti-aliasing GD does not do.** GD draws filled shapes with hard, stair-stepped edges. [`Canvas`](src/Canvas.php) draws everything at twice the size and resamples down, which smooths every edge. Rounded rectangles are filled one scanline at a time from the circle equation, because joining GD's ellipses to rectangles leaves a visible notch where the curve meets the straight edge.

**Story safe zones.** Instagram covers about 250px at the top of a story with the profile bar and about 250px at the bottom with the reply bar. Story cards keep all content between the two.

## Tests

The README images are the test fixtures. [`GoldenImageTest`](tests/Rendering/GoldenImageTest.php) renders every example card in [`examples/cards.php`](examples/cards.php) in every format and compares the result, pixel by pixel, with the committed PNGs in [`docs/examples`](docs/examples). If a change moves anything, the test fails and writes the new render plus a magenta-highlighted diff to `tests/_failures`.

GD's text rendering comes from the system FreeType library, so output is only comparable on the same version. Tests run in a pinned Docker image, both locally and in CI. Inside it, rendering is deterministic: unchanged cards differ by exactly zero pixels. The threshold is 0.001% of pixels, about a dozen on a square card. That is strict enough that one changed glyph fails it. Making the progress bar 2px thicker changes 0.6% to 21% of the pixels, depending on the format.

Unit tests cover the decisions that do not need pixels: contrast maths against WCAG reference values, money formatting, progress and stretch-goal rules, word wrapping, truncation, and each step of the amount-fitting fallback. The fitting tests measure their widths with the real font and sit one pixel either side of each boundary.

```
67 tests, 240 assertions. PHPStan level 8, Pint.
```

## Usage

```php
use ShareCard\CardData;
use ShareCard\Format;
use ShareCard\Renderer;

$card = new CardData(
    title: 'Shave for the Seals',
    organiser: 'Priya Natarajan',
    cause: 'Coastal Rescue Network',
    raised: 1_800_00,          // minor units: cents
    goal: 1_000_00,
    stretchGoal: 2_500_00,
    primary: '#14213d',
    accent: '#fca311',
    heroPath: '/path/to/cover.jpg',   // optional
    avatarPath: '/path/to/avatar.jpg', // optional
);

file_put_contents('og.png', (new Renderer)->render($card, Format::OpenGraph));
```

Amounts are integers in cents, so no float ever touches money. Displayed amounts round down: a card never claims a dollar that has not been raised.

## Run it

You need Docker.

```sh
docker compose run --rm app composer install
docker compose run --rm app vendor/bin/phpunit
docker compose run --rm app composer examples     # re-render docs/examples
```

To accept an intended visual change, regenerate the golden images and review the changed PNGs in your diff before committing:

```sh
docker compose run --rm -e UPDATE_GOLDEN=1 app vendor/bin/phpunit
```

## Limits

- **Rendering takes 0.3 to 0.6 seconds per card** (Open Graph to Story), mostly PNG compression. Render when the campaign or its total changes and cache the file. Don't render per request.
- **Latin, Greek, and Cyrillic only.** Those are the scripts the bundled font covers (checked glyph by glyph). Chinese, Japanese, Korean, and Arabic have no glyphs in it and render as boxes. A font with more coverage fixes CJK, but not Arabic, Hebrew, Devanagari, or Thai: GD has no text shaping, so those would render disconnected or misordered. They need HarfBuzz, through Imagick or a headless browser.
- **No emoji.** The bundled font has no emoji glyphs, and GD cannot draw colour fonts.
- **Local files only.** The renderer does not fetch photos from URLs. Downloading user-supplied URLs belongs in the caller, behind timeouts, size limits, and an allow-list.

## Background

I built share cards like these in production for a fundraising platform. This is a from-scratch rebuild with its own design, data, and code; nothing from that codebase is included. More of my work is at [rizkik.me](https://rizkik.me).

Set in [IBM Plex Sans](https://github.com/IBM/plex), included under the SIL Open Font License ([`resources/fonts/OFL.txt`](resources/fonts/OFL.txt)).
