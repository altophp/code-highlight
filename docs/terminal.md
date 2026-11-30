# Terminal output

`Highlighter::highlightAnsi()` renders source code as text with ANSI escape
sequences. Console commands, terminal user interfaces, and CLI scripts can
print the result directly. It uses the same parser, languages, and theme as
`highlight()`.

## Print highlighted code

```php
<?php

declare(strict_types=1);

require __DIR__.'/vendor/autoload.php';

use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\CardulaTheme;

$highlighter = new Highlighter(new CardulaTheme());

$code = <<<'PHP'
<?php

function greet(string $name): string
{
    return "Hello, {$name}";
}
PHP;

echo $highlighter->highlightAnsi($code, 'php').PHP_EOL;
```

Run the script in a terminal: keywords, strings, and names appear in the
Cardula Dark colors. The returned string has no trailing line break.

The method accepts the arguments of `highlight()` plus a color mode. The call
below names every argument; the optional ones show their default values:

```php
use Alto\Code\Highlight\Ansi\AnsiColorMode;

$output = $highlighter->highlightAnsi(
    code: $code,
    language: 'php',
    lineNumbers: false,
    highlightLines: [],
    colorMode: AnsiColorMode::TrueColor,
);
```

Language identifiers resolve exactly as in `highlight()`. Unknown identifiers
throw `LanguageNotFoundException`.

## Theme colors

The terminal styles come from the theme stylesheet. For each scope, the
highlighter reads the rules that target the scope's CSS classes and keeps four
declarations:

| CSS declaration | Terminal attribute |
|---|---|
| `color` | Foreground color |
| `font-weight` of `bold`, `bolder`, or 600 and above | Bold |
| `font-style` of `italic` or `oblique` | Italic |
| `text-decoration` containing `underline` | Underline |

Colors written as hexadecimal values or `rgb()` are supported. Named colors
such as `slategray` are ignored, and the token keeps the terminal default
color. Built-in themes and stylesheets loaded through
[theme adapters](themes/adapters.md) work the same way.

The output never sets a background color. Whitespace and text without a style
keep the terminal's own colors. Choose a dark theme for a dark terminal and a
light theme for a light one.

## Color modes

`AnsiColorMode::TrueColor` emits the exact theme colors as 24-bit sequences.
Most current terminals support them.

`AnsiColorMode::Xterm256` maps each color to the closest entry of the xterm
256-color palette, for terminals without 24-bit support:

```php
use Alto\Code\Highlight\Ansi\AnsiColorMode;

$colorMode = 'truecolor' === getenv('COLORTERM') || '24bit' === getenv('COLORTERM')
    ? AnsiColorMode::TrueColor
    : AnsiColorMode::Xterm256;

echo $highlighter->highlightAnsi($code, 'php', colorMode: $colorMode).PHP_EOL;
```

The highlighter does not inspect the environment itself. The calling
application decides whether its output supports colors.

## Line numbers

`lineNumbers: true` prefixes every line with its number, right-aligned on four
columns and dimmed. Numbers listed in `highlightLines` are bold instead:

```php
echo $highlighter->highlightAnsi(
    $code,
    'php',
    lineNumbers: true,
    highlightLines: [5],
).PHP_EOL;
```

## Source safety

Source text may come from users, files, or logs. Before rendering, the
highlighter removes the control characters a terminal could interpret: ESC,
BEL, backspace, carriage return, the C1 controls, and the rest of the C0 range.
Tabs and line feeds are kept. Invalid UTF-8 bytes are replaced with `?`.

A source line such as `"\e[2J"` is therefore printed as the visible text
`[2J` and cannot clear the screen, change the window title, or rewrite
previous lines.

Every styled segment ends with a reset sequence, including before each line
break. Styles do not leak into the following line or into later output.

## Symfony Console

Symfony Console parses `<tag>` markup in output text. Write the highlighted
code with `OUTPUT_RAW` so markup-like source such as `<div>` stays intact, and
fall back to plain text when the output is not decorated:

```php
use Symfony\Component\Console\Output\OutputInterface;

if ($output->isDecorated()) {
    $output->writeln(
        $highlighter->highlightAnsi($code, 'php'),
        OutputInterface::OUTPUT_RAW,
    );
} else {
    $output->writeln($code, OutputInterface::OUTPUT_RAW);
}
```

## Custom terminal styles

`AnsiTheme` holds the style of each scope. `AnsiTheme::fromTheme()` builds it
from a theme; the constructor accepts explicit styles keyed by scope value.
`fromTheme($theme, 'json')` also applies the stylesheet rules scoped to that
language, such as `.language-json .github-dark-attribute`; `highlightAnsi()`
passes its language.
Render a parsed stream with `AnsiRenderer`:

```php
use Alto\Code\Highlight\Ansi\AnsiRenderer;
use Alto\Code\Highlight\Ansi\AnsiStyle;
use Alto\Code\Highlight\Ansi\AnsiTheme;
use Alto\Code\Highlight\CodeParser;
use Alto\Code\Highlight\Scope;

$keyword = new AnsiStyle('#d73a49', bold: true);

$theme = new AnsiTheme([
    Scope::Comment->value => new AnsiStyle('#6a737d', italic: true),
    Scope::Keyword->value => $keyword,
    Scope::KeywordControl->value => $keyword,
    Scope::KeywordDeclaration->value => $keyword,
    Scope::String->value => new AnsiStyle('#032f62'),
]);

$stream = (new CodeParser())->parse($code, 'php');

echo (new AnsiRenderer($theme))->render($stream, lineNumbers: true).PHP_EOL;
```

Each `Scope` case is looked up on its own: `Scope::KeywordControl` does not
fall back to the `Scope::Keyword` style. Scopes without a style keep the
terminal default. `AnsiStyle` accepts `#rgb` or `#rrggbb` colors and throws
`InvalidArgumentException` for any other value.
