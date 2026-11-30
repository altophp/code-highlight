<h1 align="center">
  <a href="https://altophp.com/code-highlight">
    <img src=".github/alto-code-highlight.svg" alt="ALTO Code Highlight">
  </a>
</h1>

Server-side syntax highlighting for PHP applications, with semantic scopes,
embedded languages, and no third-party PHP package dependencies at runtime.

<p align="center">
  <img alt="PHP Version" src="https://img.shields.io/badge/PHP-8.4%2B-00B7FF?logoColor=00B7FF&amp;labelColor=050608">
  <img alt="CI" src="https://img.shields.io/github/actions/workflow/status/altophp/code-highlight/CI.yml?branch=main&amp;label=Tests&amp;labelColor=050608&amp;color=00B7FF">
  <a href="https://packagist.org/packages/alto/code-highlight"><img alt="Packagist" src="https://img.shields.io/packagist/v/alto/code-highlight?label=Packagist&amp;labelColor=050608&amp;color=00B7FF"></a>
  <img alt="License" src="https://img.shields.io/github/license/altophp/code-highlight?label=License&amp;labelColor=050608&amp;color=00B7FF">
  <a href="https://github.com/sponsors/smnandre"><img alt="GitHub Sponsors" src="https://img.shields.io/github/sponsors/smnandre?logo=githubsponsors&amp;logoColor=00B7FF&amp;label=%20Sponsor&amp;labelColor=050608&amp;color=00B7FF"></a>
</p>

![PHP highlighted with the Alto Dark theme](docs/assets/examples/alto-dark/php.png)

Highlighting runs entirely in PHP. It needs no browser runtime, Node.js
process, or external service. Its parsers assign semantic scopes, so themes can
distinguish a function definition from a call or a type definition from a
reference.

## Quick Start

```php
<?php

use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\AltoTheme;

$theme = new AltoTheme();
$highlighter = new Highlighter($theme);
$code = '<?php echo "Hello, Alto!";';

echo '<style>'.$theme->getStylesheet().'</style>';
echo $highlighter->highlight($code, 'php');
```

`highlight()` returns escaped HTML inside
`<pre class="alto-highlight"><code>…</code></pre>`. Emit a theme stylesheet
once per page, then reuse the highlighter for every code block.

## Installation

Install ALTO Code Highlight with Composer:

```bash
composer require alto/code-highlight
```

ALTO Code Highlight requires PHP 8.4 or later (tested up to PHP 8.6),
Mbstring, and Tokenizer.
Tokenizer is included with PHP; Mbstring is available in most PHP distributions
but must be enabled.

See the [installation guide](docs/installation.md) for verification and
troubleshooting.

## Parse without rendering

Use `CodeParser` when another component needs semantic tokens instead of HTML:

```php
use Alto\Code\Highlight\CodeParser;

$stream = (new CodeParser())->parse(
    '$total = array_sum($prices);',
    'php',
);

foreach ($stream as $token) {
    echo $token->text.' '.$token->scope->value.PHP_EOL;
}
```

`parse()` returns a `ParsedStream` and preserves the caller's source exactly:
`$stream->toString()` is the original code. It also resolves configured
embedded languages, without requiring a theme or choosing an output format.

## What it covers

- **32 languages:** the PHP web stack plus common programming, markup, data,
  configuration, and query languages.
- **Semantic highlighting:** context-aware scopes for definitions, calls,
  types, variables, constants, and other language concepts.
- **Embedded languages:** CSS and JavaScript in HTML/SVG, TypeScript and JSON
  scripts in HTML, fenced code in Markdown, code blocks in reStructuredText,
  and language blocks in Twig.
- **Line controls:** optional line numbers and selected-line emphasis.
- **Terminal output:** ANSI escape sequences in theme colors for console
  applications.
- **26 built-in variants:** 13 theme families: Alto, Cafein, Cardula,
  Cupertino, Dusk, Eboo, Edo, GitHub, Midnight, Neo, Polar, Solar, and Versus.
- **Theme compatibility:** adapters for Highlight.js CSS, Prism CSS, and
  TextMate `.tmTheme` files.

## Documentation

| Guide | Contents |
|---|---|
| [Installation](docs/installation.md) | Requirements, Composer, and verification |
| [Getting started](docs/getting-started.md) | Complete rendering, line numbers, and errors |
| [Examples](docs/examples.md) | Rendered language and theme previews |
| [Languages](docs/languages.md) | Exact identifiers and language capabilities |
| [Themes](docs/themes.md) | Built-in variants and visual examples |
| [Terminal output](docs/terminal.md) | ANSI rendering, color modes, and source safety |
| [Compatibility](docs/compatibility.md) | Exceptions and supported public boundaries |

The [documentation index](docs/index.md) lists these pages in site navigation
order and links their focused guides.

The complete source examples are available in [`examples/languages/`](examples/languages/).

## Languages

Use the lowercase identifier in the second argument to `highlight()`:

```text
bash        c            cpp          csharp       css
diff        dockerfile   dotenv       go           html
http        ini          java         javascript   json
kotlin      makefile     markdown     php          python
rst         ruby         rust         scss         sql
svg         swift        toml         twig         typescript
xml         yaml
```

C and C++ also accept file-extension aliases: `h` for C, and `c++`, `cc`,
`cxx`, `hpp` or `hxx` for C++.

Choosing `php` parses the source as PHP from its first byte. An opening tag is
optional:

```php
$html = $highlighter->highlight(
    '$total = array_sum($prices);',
    'php',
);
```

The returned text and token positions are relative to the caller's source. The
legacy `php-snippet` identifier remains an alias for `php`; `sh` and `zsh` are
aliases for `bash`, `kt` and `kts` are aliases for `kotlin`, and `rest` is an
alias for `http`.

## Line numbers and highlighted lines

```php
$html = $highlighter->highlight(
    code: $code,
    language: 'php',
    lineNumbers: true,
    highlightLines: [2, 3],
);
```

## Choose a theme

```php
use Alto\Code\Highlight\Theme\GitHubTheme;

$light = new GitHubTheme(dark: false);
$dark = new GitHubTheme();
```

Browse the [built-in theme matrix](docs/themes.md), learn how to
[create a theme](docs/themes/creating.md), or reuse an existing stylesheet
through a [theme adapter](docs/themes/adapters.md).

## Terminal output

`highlightAnsi()` renders the same code with ANSI escape sequences, in the
theme colors, for console commands and CLI scripts:

```php
echo $highlighter->highlightAnsi($code, 'php', lineNumbers: true).PHP_EOL;
```

Control characters in the source are removed, so highlighted input cannot
emit its own escape sequences. See [Terminal output](docs/terminal.md) for
color modes, Symfony Console usage, and custom styles.

## Integrations

[alto/twig-code-highlight](https://github.com/altophp/twig-code-highlight)
adds blocks and filters for Twig applications. The package remains
framework-independent and can be used in Symfony controllers, Laravel views,
static generators, or any PHP rendering pipeline.

## Contributing

Contributions of all kinds are welcome. Visit the
[project on GitHub](https://github.com/altophp/code-highlight) to
[report a bug](https://github.com/altophp/code-highlight/issues/new),
[suggest a feature](https://github.com/altophp/code-highlight/issues/new), or
[open a pull request](https://github.com/altophp/code-highlight/pulls).

Before submitting code, run:

```bash
# Runs PHP CS Fixer, PHPStan, and PHPUnit
composer qa
```

Changes to public behavior should include tests and documentation.

`tests/Unit/PygmentsComparisonTest.php` compares token categories with
[Pygments](https://pygments.org/) through `bin/pygments-tokenize`. Without
Python 3 and Pygments the comparison is skipped. Set `ALTO_REQUIRE_PYGMENTS=1`
to make it fail instead; CI installs Pygments 2.21.0 and sets this variable:

```bash
pip install "pygments==2.21.0"
ALTO_REQUIRE_PYGMENTS=1 composer test
```

Language parser fixtures live under `tests/Language/`. Public showcase
examples under `examples/languages/` are documentation samples rather than
exhaustive parser tests.

## Support

ALTO Code Highlight is open source and independently maintained by
[Simon André](https://smnandre.dev). If it is useful to your work, you can
support its continued development through
[GitHub Sponsors](https://github.com/sponsors/smnandre).

Sharing the package or
[starring it on GitHub](https://github.com/altophp/code-highlight) also helps.

## License

ALTO Code Highlight is released by [ALTO PHP](https://altophp.com) under the
[MIT License](LICENSE).
