# Highlight code

`highlight()` turns source code into one HTML code block: the source is
escaped, and each token sits in a `<span>` whose class the theme styles.

```php
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\AltoTheme;

$highlighter = new Highlighter(new AltoTheme());

echo $highlighter->highlight('<a title="Fish & chips">Menu</a>', 'html');
```

```html
<pre class="alto-highlight language-html"><code class="language-html"><span class="alto-keyword">&lt;</span><span class="alto-keyword">a</span> <span class="alto-variable">title</span><span class="alto-punctuation">=</span><span class="alto-string">&quot;Fish &amp; chips&quot;</span><span class="alto-keyword">&gt;</span>Menu<span class="alto-keyword">&lt;/</span><span class="alto-keyword">a</span><span class="alto-keyword">&gt;</span></code></pre>
```

`highlight()` takes the source, a language identifier, and two optional
arguments for line numbers. It returns a string and leaves the highlighter
unchanged, so one highlighter renders every code block of a page.

## Output markup

The code block has the same shape for every language and theme:

- `<pre class="alto-highlight language-html">` wraps the block: the
  stylesheet styles the container through `alto-highlight`.
- `<code class="language-html">` holds the tokens. The language class uses
  the registered identifier, so `kt` gives `language-kotlin`.
- Each token is a `<span>` with the class the theme gives its scope.
  Whitespace, and scopes the theme leaves without a class, stay as plain
  text.
- Line breaks of the source stay as `\n` characters inside `<code>`.

The highlighter escapes the source with `htmlspecialchars()`: `<`, `>`, `&`,
and both quotes become entities, and invalid UTF-8 bytes become U+FFFD.
Insert the returned HTML as it is. Escaping it again, as a template engine
does by default, shows the tags as text: mark it safe, for example with the
`raw` filter in Twig.

A theme can add classes of its own: the
[Highlight.js adapter](themes/adapters.md) adds `hljs` to `<code>`.

## Line numbers

Pass `lineNumbers: true` to start each line with its number. To draw the
reader's eye to some lines, list their numbers, from 1, in `highlightLines`:

```php
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\AltoTheme;

$highlighter = new Highlighter(new AltoTheme());

$code = <<<'PHP'
$total = 0;
foreach ($prices as $price) {
    $total += $price;
}
PHP;

echo $highlighter->highlight($code, 'php', lineNumbers: true, highlightLines: [3]);
```

```html
<pre class="alto-highlight language-php"><code class="language-php"><span class="alto-line-number">   1</span> <span class="alto-variable">$total</span> <span class="alto-operator">=</span> <span class="alto-number">0</span><span class="alto-punctuation">;</span>
<span class="alto-line-number">   2</span> <span class="alto-keyword">foreach</span> <span class="alto-punctuation">(</span><span class="alto-variable">$prices</span> <span class="alto-keyword">as</span> <span class="alto-variable">$price</span><span class="alto-punctuation">)</span> <span class="alto-punctuation">{</span>
<span class="alto-line-number alto-highlighted">   3</span>     <span class="alto-variable">$total</span> <span class="alto-punctuation">+=</span> <span class="alto-variable">$price</span><span class="alto-punctuation">;</span>
<span class="alto-line-number">   4</span> <span class="alto-punctuation">}</span></code></pre>
```

Each number is right-aligned on four characters and followed by a space. A
listed line gets the `alto-highlighted` class on its number only, not on the
code of the line. Without `lineNumbers: true`, `highlightLines` has no effect.

### Style the numbers

The built-in themes color the tokens and leave the two line classes to your
stylesheet:

```css
.alto-line-number {
    color: color-mix(in srgb, currentColor 55%, transparent);
    user-select: none;
}

.alto-line-number.alto-highlighted {
    color: inherit;
    font-weight: 700;
}
```

`user-select: none` keeps the numbers out of the text a reader copies.

## Language identifiers

The second argument names the language: `php`, `html`, `kotlin`, and the
other identifiers of [Languages](languages.md). The highlighter trims it and
compares it without case, then resolves the
[aliases](languages.md#aliases), such as `sh` for `bash` or `kt` for
`kotlin`. It never guesses the language from the code or a file name.

### PHP without an opening tag

The `php` identifier reads PHP from the first byte, with or without `<?php`.
A one-line snippet highlights as PHP code:

```php
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\AltoTheme;

$highlighter = new Highlighter(new AltoTheme());

echo $highlighter->highlight('$page->getByRole("button")->click();', 'php');
```

```html
<pre class="alto-highlight language-php"><code class="language-php"><span class="alto-variable">$page</span><span class="alto-operator">-&gt;</span><span class="alto-function">getByRole</span><span class="alto-punctuation">(</span><span class="alto-string">&quot;button&quot;</span><span class="alto-punctuation">)</span><span class="alto-operator">-&gt;</span><span class="alto-function">click</span><span class="alto-punctuation">(</span><span class="alto-punctuation">)</span><span class="alto-punctuation">;</span></code></pre>
```

The parser adds an opening tag for PHP's tokenizer and removes it from the
result: the output, the line numbers, and the token positions match the code
you passed.

## Highlighter setup

The constructor takes the theme and two optional arguments:

- `theme` (`ThemeInterface`): the theme whose classes the spans get.
- `embeddedRegistry` (`EmbeddedLanguageRegistry|null`, `null`): which
  languages a host hands to another parser; `null` keeps the built-in rules
  of [Embedded languages](languages/embedded.md).
- `languages` (`list<LanguageInterface>|null`, `null`): the parsers the
  highlighter knows; `null` gives the 32 built-in languages.

A `languages` list replaces the built-in list. To add one parser and keep the
others, call `registerLanguage()` instead, as in
[Languages](languages.md#custom-languages).

`getTheme()` returns the theme passed to the constructor. To render with
another theme, create another highlighter.

## Limits and failures

- Throws `Alto\Code\Highlight\Exception\LanguageNotFoundException` when the
  identifier matches no language and no alias. The message names the
  identifier as the highlighter resolved it.
- Incomplete code still highlights: an unclosed string or bracket keeps its
  text, with the scopes the parser could give.
- The PHP and JavaScript parsers wrap an internal failure in
  `Alto\Code\Highlight\Exception\ParseException`.

When the language comes from user input, catch the exception and show the
code escaped, without colors:

```php
use Alto\Code\Highlight\Exception\LanguageNotFoundException;
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\AltoTheme;

$highlighter = new Highlighter(new AltoTheme());
$code = 'console.log("<ready>");';

try {
    $html = $highlighter->highlight($code, 'js');
} catch (LanguageNotFoundException $exception) {
    echo $exception->getMessage().PHP_EOL;
    $html = '<pre><code>'.htmlspecialchars($code).'</code></pre>';
}

echo $html;
```

```text
Language "js" is not supported or could not be found.
<pre><code>console.log(&quot;&lt;ready&gt;&quot;);</code></pre>
```
