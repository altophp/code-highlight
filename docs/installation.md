# Installation

ALTO Code Highlight needs PHP 8.4 or later with the `mbstring` and
`tokenizer` extensions.

## Requirements

- PHP 8.4 or later, tested on 8.4, 8.5, and 8.6.
- `ext-mbstring`: handles UTF-8 text in terminal output and in the
  JavaScript parser.
- `ext-tokenizer`: drives the PHP parser.
- `ext-simplexml`, optional: reads TextMate `.tmTheme` files in the
  [theme adapters](themes/adapters.md); every other feature works without it.

The package has no runtime dependency on other Composer packages.

## Install the package

```bash
composer require alto/code-highlight
```

## Verify

```bash
composer show alto/code-highlight
```

Then highlight one line of PHP:

```php
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\AltoTheme;

$highlighter = new Highlighter(new AltoTheme());

echo $highlighter->highlight('echo "Ready";', 'php');
```

```html
<pre class="alto-highlight language-php"><code class="language-php"><span class="alto-keyword">echo</span> <span class="alto-string">&quot;Ready&quot;</span><span class="alto-punctuation">;</span></code></pre>
```

When this works, continue with [Getting started](getting-started.md).

## Troubleshooting

### Composer rejects the PHP version

Composer checks the PHP version of the command line, which can differ from
the one your web server runs. Compare the two, then check the platform:

```bash
php --version
composer check-platform-reqs
```

Run Composer with a PHP 8.4 or later binary.

### An extension is missing

Composer reports `ext-mbstring` or `ext-tokenizer` as missing when the PHP
binary lacks it. Check both in the same binary:

```bash
php --ri mbstring
php --ri tokenizer
```

Install or enable the missing extension, then run `composer require` again.
