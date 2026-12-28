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

## Installation

Install ALTO Code Highlight with Composer:

```bash
composer require alto/code-highlight
```

ALTO Code Highlight requires PHP 8.4 or later (tested up to PHP 8.6), with
the `mbstring` and `tokenizer` extensions.

See the [installation guide](docs/installation.md) for verification and
troubleshooting.

## Quick Start

```php
<?php

require __DIR__.'/vendor/autoload.php';

use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\AltoTheme;

$highlighter = new Highlighter(new AltoTheme());

echo $highlighter->highlight('<?php echo "Hello";', 'php');
```

```html
<pre class="alto-highlight language-php"><code class="language-php"><span class="alto-constant">&lt;?php </span><span class="alto-keyword">echo</span> <span class="alto-string">&quot;Hello&quot;</span><span class="alto-punctuation">;</span></code></pre>
```

`highlight()` returns the code block as escaped HTML. Put the theme
stylesheet, `$highlighter->getTheme()->getStylesheet()`, once in the page,
then reuse the highlighter for every code block.

## Parse without rendering

Use `CodeParser` when another component needs semantic tokens instead of HTML:

```php
use Alto\Code\Highlight\CodeParser;

$stream = (new CodeParser())->parse('$total = array_sum($prices);', 'php');

foreach ($stream->withoutWhitespace() as $token) {
    printf("%-10s %s\n", $token->text, $token->scope->value);
}
```

```text
$total     variable
=          operator
array_sum  function.call
(          punctuation
$prices    variable
)          punctuation
;          punctuation
```

Each token also carries its line, column, and byte offset; joined, the
tokens give back the source exactly. See [Parse code](docs/parse-code.md).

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
| [Installation](docs/installation.md) | Requirements, install, verify |
| [Getting started](docs/getting-started.md) | A highlighted page in three steps |
| [Highlight code](docs/highlight-code.md) | HTML output, line numbers, errors |
| [Parse code](docs/parse-code.md) | Tokens, scopes, and positions |
| [Terminal output](docs/terminal.md) | ANSI colors and source safety |
| [Languages](docs/languages.md) | Identifiers, aliases, custom languages |
| [Embedded languages](docs/languages/embedded.md) | HTML, SVG, Markdown, Twig |
| [Themes](docs/themes.md) | Built-in themes, adapters, custom themes |

The [documentation index](docs/index.md) lists every page in site
navigation order.

## Languages

Pass the lowercase identifier as the second argument of `highlight()`:

```text
bash        c            cpp          csharp       css
diff        dockerfile   dotenv       go           html
http        ini          java         javascript   json
kotlin      makefile     markdown     php          python
rst         ruby         rust         scss         sql
svg         swift        toml         twig         typescript
xml         yaml
```

Aliases cover file extensions and dialects: `sh` and `zsh` for `bash`, `h`
for `c`, `c++`, `cc`, `cxx`, `hpp`, and `hxx` for `cpp`, `kt` and `kts` for
`kotlin`, and `rest` for `http`. The `php` identifier reads PHP with or
without an opening tag. Each language has a sample file in
[`examples/languages/`](examples/languages/).

## Themes and terminal output

Pass `lineNumbers: true` to number the lines. Use `highlightLines` to mark
selected line numbers in the gutter. Choose one of the [built-in themes](docs/themes.md),
[create a theme](docs/themes/creating.md), or reuse a Highlight.js, Prism,
or TextMate stylesheet through a [theme adapter](docs/themes/adapters.md).

`highlightAnsi()` renders the same code with ANSI escape sequences, in the
theme colors, for console commands. It removes the control characters of
the source, so highlighted input cannot emit its own escape sequences. See
[Terminal output](docs/terminal.md).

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
