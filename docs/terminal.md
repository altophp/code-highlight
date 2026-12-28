# Terminal output

`highlightAnsi()` renders source code for a terminal: the same tokens as
`highlight()`, colored with ANSI escape sequences in the theme's colors.
Console commands and CLI scripts print the result as it is.

```php
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\CardulaTheme;

$highlighter = new Highlighter(new CardulaTheme());

$ansi = $highlighter->highlightAnsi('echo "Hi";', 'php');

echo str_replace("\e", '\e', $ansi);
```

```text
\e[38;2;255;121;198mecho\e[0m \e[38;2;241;250;140m"Hi"\e[0m\e[38;2;248;248;242m;\e[0m
```

The examples on this page replace the escape character with `\e` to show the
sequences; in your command, print `$ansi` itself. The string has no trailing
line break.

`highlightAnsi()` takes the arguments of `highlight()` and a color mode:

- `code` (string): the source.
- `language` (string): a language identifier, resolved as for `highlight()`.
- `lineNumbers` (bool, `false`): starts each line with its number.
- `highlightLines` (`list<int>`, `[]`): line numbers, from 1, shown bold.
- `colorMode` (`AnsiColorMode`, `AnsiColorMode::TrueColor`): 24-bit colors,
  or the nearest of 256.

## Theme colors

The terminal colors come from the theme stylesheet. For each scope, the
highlighter reads the rules that target the scope's class and keeps four
declarations:

| CSS declaration | Terminal attribute |
| --- | --- |
| `color` | Foreground color |
| `font-weight` of `bold`, `bolder`, or 600 and above | Bold |
| `font-style` of `italic` or `oblique` | Italic |
| `text-decoration` with `underline` | Underline |

Colors written in hexadecimal or `rgb()` become terminal colors. A named
color such as `slategray` leaves the token in the terminal's default color.
The built-in themes and the [theme adapters](themes/adapters.md) work the
same way.

The output sets no background: whitespace and unstyled text keep the
terminal's own colors. Choose a dark theme for a dark terminal and a light
theme for a light one.

## Color modes

`AnsiColorMode::TrueColor` writes the exact theme colors as 24-bit
sequences. For a terminal limited to 256 colors, `AnsiColorMode::Xterm256`
picks the nearest entry of the xterm palette:

```php
use Alto\Code\Highlight\Ansi\AnsiColorMode;
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\CardulaTheme;

$highlighter = new Highlighter(new CardulaTheme());

$ansi = $highlighter->highlightAnsi('echo "Hi";', 'php', colorMode: AnsiColorMode::Xterm256);

echo str_replace("\e", '\e', $ansi);
```

```text
\e[38;5;212mecho\e[0m \e[38;5;228m"Hi"\e[0m\e[38;5;255m;\e[0m
```

The highlighter reads no environment variable: your application chooses the
mode, for example from `COLORTERM`, which terminals with 24-bit colors set to
`truecolor` or `24bit`.

## Line numbers

`lineNumbers: true` starts each line with its number, right-aligned on four
characters and dimmed. The numbers listed in `highlightLines` are bold
instead:

```php
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\CardulaTheme;

$highlighter = new Highlighter(new CardulaTheme());

$ansi = $highlighter->highlightAnsi("\$a = 1;\n\$b = 2;", 'php', lineNumbers: true, highlightLines: [2]);

echo str_replace("\e", '\e', $ansi);
```

```text
\e[2m   1\e[0m \e[38;2;139;233;253m$a\e[0m \e[38;2;255;121;198m=\e[0m \e[38;2;189;147;249m1\e[0m\e[38;2;248;248;242m;\e[0m
\e[1m   2\e[0m \e[38;2;139;233;253m$b\e[0m \e[38;2;255;121;198m=\e[0m \e[38;2;189;147;249m2\e[0m\e[38;2;248;248;242m;\e[0m
```

Each styled segment ends with a reset, also before every line break, so no
style runs into the next line or into later output.

## Source safety

Source text can come from users, files, or logs. Before rendering, the
highlighter removes the control characters a terminal would act on: ESC, BEL,
backspace, carriage return, and the rest of the C0 and C1 ranges. Tabs and
line feeds stay, and invalid UTF-8 bytes become `?`. An escape sequence in
the source prints as visible text:

```php
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\CardulaTheme;

$highlighter = new Highlighter(new CardulaTheme());

$ansi = $highlighter->highlightAnsi("echo \"\e[2J\";", 'php');

echo str_replace("\e", '\e', $ansi);
```

```text
\e[38;2;255;121;198mecho\e[0m \e[38;2;241;250;140m"[2J"\e[0m\e[38;2;248;248;242m;\e[0m
```

The `\e[2J` of the source, which clears the screen, prints as `[2J`.

## Symfony Console

Symfony Console reads `<tag>` markup in the text it writes, and would turn a
`<div>` of the source into a style. Write the highlighted code with
`$output->writeln($ansi, OutputInterface::OUTPUT_RAW)` to keep it as it is.
When `$output->isDecorated()` returns `false`, as with output piped to a
file, write the source without colors instead, also with `OUTPUT_RAW`.

## Custom terminal styles

To style the terminal without a CSS theme, give each scope an `AnsiStyle`
in an `AnsiTheme`, then render a parsed stream with `AnsiRenderer`:

```php
use Alto\Code\Highlight\Ansi\AnsiRenderer;
use Alto\Code\Highlight\Ansi\AnsiStyle;
use Alto\Code\Highlight\Ansi\AnsiTheme;
use Alto\Code\Highlight\CodeParser;
use Alto\Code\Highlight\Scope;

$theme = new AnsiTheme([
    Scope::Comment->value => new AnsiStyle('#6a737d', italic: true),
    Scope::KeywordControl->value => new AnsiStyle('#d73a49', bold: true),
    Scope::String->value => new AnsiStyle('#032f62'),
]);

$stream = (new CodeParser())->parse('echo "Hi"; // greet', 'php');

echo str_replace("\e", '\e', (new AnsiRenderer($theme))->render($stream));
```

```text
\e[38;2;215;58;73;1mecho\e[0m \e[38;2;3;47;98m"Hi"\e[0m; \e[38;2;106;115;125;3m// greet\e[0m
```

- `AnsiStyle` takes a `#rgb` or `#rrggbb` color, or `null`, and the `bold`,
  `italic`, and `underline` flags, all `false` by default.
- `AnsiTheme` looks each scope up on its own: a style for `Scope::Keyword`
  leaves `Scope::KeywordControl` unstyled. A scope without a style keeps the
  terminal's default color, as the `;` above.
- `AnsiTheme::fromTheme($theme, 'json')` builds the styles from a CSS theme,
  with the rules the stylesheet scopes to that language, such as
  `.language-json`. `highlightAnsi()` calls it for you.
- `AnsiRenderer` takes the color mode as its second argument, and `render()`
  takes `lineNumbers` and `highlightLines` as `highlightAnsi()` does.

## Limits and failures

- Throws `Alto\Code\Highlight\Exception\LanguageNotFoundException` when the
  identifier matches no language and no alias.
- `AnsiStyle` throws `InvalidArgumentException` for a color other than
  `#rgb` or `#rrggbb`, such as `slategray`.
