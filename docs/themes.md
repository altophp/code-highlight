# Themes

Alto Code Highlight includes 13 theme families and 26 selectable variants. A
theme maps semantic scopes to CSS classes and provides the stylesheet for those
classes.

Continue with:

- [Adapters](themes/adapters.md) for local Highlight.js, Prism, or TextMate themes.
- [Creating](themes/creating.md) to implement a theme from semantic scopes.

## Built-in variants

| Family | Variant | Mode | Constructor |
|---|---|---|---|
| Alto | Alto Dark | Dark | `new AltoTheme()` |
| Alto | Alto Light | Light | `new AltoTheme(dark: false)` |
| Cafein | Cafein Dark | Dark | `new CafeinTheme()` |
| Cafein | Cafein Light | Light | `new CafeinTheme(dark: false)` |
| Cardula | Cardula Dark | Dark | `new CardulaTheme()` |
| Cardula | Cardula Light | Light | `new CardulaTheme(dark: false)` |
| Cupertino | Cupertino Dark | Dark | `new CupertinoTheme()` |
| Cupertino | Cupertino Light | Light | `new CupertinoTheme(dark: false)` |
| Dusk | Dusk Dark | Dark | `new DuskTheme()` |
| Dusk | Dusk Mirage | Dark | `new DuskTheme(mirage: true)` |
| Dusk | Dusk Light | Light | `new DuskTheme(dark: false)` |
| Eboo | Eboo Dark | Dark | `new EbooTheme()` |
| Eboo | Eboo Light | Light | `new EbooTheme(dark: false)` |
| Edo | Edo Night | Dark | `new EdoTheme()` |
| Edo | Edo Day | Light | `new EdoTheme(dark: false)` |
| GitHub | GitHub Dark | Dark | `new GitHubTheme()` |
| GitHub | GitHub Light | Light | `new GitHubTheme(dark: false)` |
| Midnight | Midnight Dark | Dark | `new MidnightTheme()` |
| Midnight | Midnight Light | Light | `new MidnightTheme(dark: false)` |
| Neo | Neo Dark | Dark | `new NeoTheme()` |
| Neo | Neo Light | Light | `new NeoTheme(dark: false)` |
| Polar | Polar | Dark | `new PolarTheme()` |
| Solar | Solar Dark | Dark | `new SolarTheme(dark: true)` |
| Solar | Solar Light | Light | `new SolarTheme()` |
| Versus | Versus Dark | Dark | `new VersusTheme()` |
| Versus | Versus Light | Light | `new VersusTheme(dark: false)` |

All classes live in the `Alto\Code\Highlight\Theme` namespace. Solar is the
only dual-mode family whose constructor defaults to its light variant. Dusk
Mirage is a softer dark variant; combining `mirage: true` with `dark: false`
throws an `InvalidArgumentException`. `ThemeInterface::isDark()` reports the
selected mode.

## Credits

| Family | Inspired by |
|---|---|
| Alto | Original palette on the ALTO brand surfaces |
| Cafein | Catppuccin Mocha and Latte |
| Cardula | Dracula Theme, and Alucard for the light variant |
| Cupertino | Original palette in the style of macOS code editors |
| Dusk | Ayu dark, mirage and light |
| Eboo | Night Owl and Light Owl |
| Edo | Tokyo Night and Tokyo Night Light |
| GitHub | GitHub Primer color system |
| Midnight | Noctis and Noctis Lux |
| Neo | Atom One Dark and One Light |
| Polar | Nord |
| Solar | Solarized |
| Versus | Visual Studio Code Dark Modern and Light Modern |

[NOTICE](../NOTICE) lists the authors, sources and licenses of the original
color schemes.

## Deprecated classes

`DraculaTheme` and `NoctisTheme` are deprecated since 1.2 and are not counted
above. `DraculaTheme` renders Cardula Dark under its former name and
`dracula-` CSS classes. `NoctisTheme` keeps its former palettes, names, and
`noctis-dark-` and `noctis-light-` classes; `MidnightTheme` uses updated
palettes. Existing stylesheets keep working.
Switch to `CardulaTheme` and `MidnightTheme` before 2.0, and regenerate the
stylesheet: the new classes use the `cardula-dark-`, `cardula-light-`,
`midnight-dark-` and `midnight-light-` prefixes.

## Select and render a theme

```php
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\GitHubTheme;

$theme = new GitHubTheme(dark: false);
$highlighter = new Highlighter($theme);

$stylesheet = $theme->getStylesheet();
$codeBlock = $highlighter->highlight($code, 'php');
```

Place `$stylesheet` once in the document `<head>` or in an application CSS
asset. Then render any number of blocks with `$codeBlock`. The stylesheet
styles the shared `.alto-highlight` container and the theme's token classes.

To switch themes, select a theme before rendering:

```php
use Alto\Code\Highlight\Theme\AltoTheme;

$dark = 'dark' === $requestedMode;
$theme = new AltoTheme(dark: $dark);
$highlighter = new Highlighter($theme);
```

Use a corresponding stylesheet and highlighter together. HTML generated with
one theme can contain different token class names from HTML generated with
another.

## Featured comparison

The same PHP example rendered with the four primary documentation variants:

| Alto Dark | Alto Light |
|---|---|
| ![PHP highlighted with Alto Dark](assets/examples/alto-dark/php.png) | ![PHP highlighted with Alto Light](assets/examples/alto-light/php.png) |

| GitHub Dark | GitHub Light |
|---|---|
| ![PHP highlighted with GitHub Dark](assets/examples/github-dark/php.png) | ![PHP highlighted with GitHub Light](assets/examples/github-light/php.png) |

The full PHP, Twig, HTML, JavaScript, and CSS matrix is available in
[Examples](examples.md).

## Line numbers and selected lines

The highlighter emits structural `alto-line-number` and `alto-highlighted`
classes when those options are enabled. Built-in theme stylesheets do not
define their layout. Add application CSS for those classes as shown in
[Getting started](getting-started.md#highlighterhighlight).

## Other theme sources

- Use [theme adapters](themes/adapters.md) for local Highlight.js, Prism, or
  TextMate theme files.
- Follow [Creating a theme](themes/creating.md) to implement
  `ThemeInterface` directly.
