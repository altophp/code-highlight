# Themes

A theme gives each scope a CSS class, and the stylesheet that colors those
classes. The highlighter writes the classes into the HTML; the page loads the
stylesheet once.

```php
use Alto\Code\Highlight\Theme\GitHubTheme;

$theme = new GitHubTheme(dark: false);

printf("%s, %s\n", $theme->getName(), $theme->isDark() ? 'dark' : 'light');
echo $theme->getCssClasses()['keyword'];
```

```text
GitHub Light, light
github-light-keyword
```

ALTO Code Highlight ships 13 theme families, most with a dark and a light
variant. You can also reuse a Highlight.js, Prism, or TextMate theme through
the [theme adapters](themes/adapters.md), or write your own, as in
[Creating a theme](themes/creating.md).

## Built-in themes

| Family | Variant | Mode | Constructor |
| --- | --- | --- | --- |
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

The classes live in the `Alto\Code\Highlight\Theme` namespace. Without
arguments, a constructor gives the dark variant, except `SolarTheme`, which
gives Solar Light. `PolarTheme` has a single, dark variant, and Dusk Mirage
is a softer dark variant of Dusk.

### Credits

| Family | Inspired by |
| --- | --- |
| Alto | Original palette on the ALTO brand surfaces |
| Cafein | Catppuccin Mocha and Latte |
| Cardula | Dracula Theme, and Alucard for the light variant |
| Cupertino | Original palette in the style of macOS code editors |
| Dusk | Ayu dark, mirage, and light |
| Eboo | Night Owl and Light Owl |
| Edo | Tokyo Night and Tokyo Night Light |
| GitHub | GitHub Primer color system |
| Midnight | Noctis and Noctis Lux |
| Neo | Atom One Dark and One Light |
| Polar | Nord |
| Solar | Solarized |
| Versus | Visual Studio Code Dark Modern and Light Modern |

The [NOTICE](../NOTICE) file lists the authors, sources, and licenses of the
original color schemes.

## Use a theme

Give the theme to the highlighter, and put its stylesheet once in the page:
in the `<head>`, or in a CSS file your page links, as in
[Getting started](getting-started.md). The stylesheet styles the
`.alto-highlight` container and every token class, so one stylesheet serves
all the code blocks of the page.

Keep the HTML and the stylesheet of the same theme together: each variant
has its own class names.

```php
use Alto\Code\Highlight\Theme\GitHubTheme;

foreach ([new GitHubTheme(), new GitHubTheme(dark: false)] as $theme) {
    printf("%-12s %s\n", $theme->getName(), $theme->getCssClasses()['keyword']);
}
```

```text
GitHub Dark  github-dark-keyword
GitHub Light github-light-keyword
```

To follow the reader's dark or light preference, render the page with the
variant you choose on the server, and its stylesheet: a highlighter holds
one theme.

## Previews

The same PHP example in the two Alto and the two GitHub variants:

| Alto Dark | Alto Light |
| --- | --- |
| ![PHP highlighted with Alto Dark](assets/examples/alto-dark/php.png) | ![PHP highlighted with Alto Light](assets/examples/alto-light/php.png) |

| GitHub Dark | GitHub Light |
| --- | --- |
| ![PHP highlighted with GitHub Dark](assets/examples/github-dark/php.png) | ![PHP highlighted with GitHub Light](assets/examples/github-light/php.png) |

[Examples](examples.md) shows Twig, HTML, JavaScript, and CSS in the same
four variants.

## Line numbers

The built-in stylesheets color the tokens and leave the line number classes,
`alto-line-number` and `alto-highlighted`, to your own CSS: see
[Style the numbers](highlight-code.md#style-the-numbers).

## Limits and failures

`DuskTheme` throws `InvalidArgumentException` when `mirage: true` comes with
`dark: false`, because Dusk Mirage is a dark variant:

```php
use Alto\Code\Highlight\Theme\DuskTheme;

try {
    new DuskTheme(dark: false, mirage: true);
} catch (InvalidArgumentException $exception) {
    echo $exception->getMessage();
}
```

```text
Dusk Mirage is a dark variant: "mirage: true" cannot be combined with "dark: false".
```
