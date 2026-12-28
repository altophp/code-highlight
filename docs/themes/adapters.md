# Theme adapters

A theme adapter reuses a Highlight.js, Prism, or TextMate theme file: the
highlighter writes the class names that theme expects, and the adapter gives
its stylesheet. Parsing stays in ALTO Code Highlight, with its own languages.

```php
use Alto\Code\Highlight\Adapter\HighlightJsThemeAdapter;
use Alto\Code\Highlight\Highlighter;

file_put_contents('github-dark.css', <<<'CSS'
.hljs { color: #c9d1d9; background: #0d1117; }
.hljs-keyword { color: #ff7b72; }
.hljs-string { color: #a5d6ff; }
CSS);

$theme = HighlightJsThemeAdapter::fromFile('github-dark.css', isDark: true);
$highlighter = new Highlighter($theme);

echo $theme->getStylesheet().PHP_EOL;
echo $highlighter->highlight('<?php echo "Hello";', 'php');
```

```html
.alto-highlight code { color: #c9d1d9; background: #0d1117; }
.alto-highlight code .hljs-keyword { color: #ff7b72; }
.alto-highlight code .hljs-string { color: #a5d6ff; }
<pre class="alto-highlight language-php"><code class="language-php hljs"><span class="hljs-meta">&lt;?php </span><span class="hljs-keyword">echo</span> <span class="hljs-string">&quot;Hello&quot;</span><span class="hljs-punctuation">;</span></code></pre>
```

Each adapter has a `fromFile()` factory that takes the path of the theme
file and an `isDark` flag. Use a file of your project: the result is the
same on every run, without network access.

## Highlight.js

`HighlightJsThemeAdapter` maps the scopes to `hljs-*` classes and adds the
`hljs` class to `<code>`. It rewrites the selectors of the stylesheet for
the markup of the highlighter, as in the example above: `.hljs` becomes
`.alto-highlight code`, and each `.hljs-*` rule applies inside it.

## Prism

`PrismThemeAdapter` maps the scopes to Prism's `token` classes. The
highlighter puts the `language-*` class on `<pre>` and `<code>`, so the
selectors of a Prism theme apply as they are, without Prism's JavaScript:

```php
use Alto\Code\Highlight\Adapter\PrismThemeAdapter;
use Alto\Code\Highlight\Highlighter;

file_put_contents('prism-tomorrow.css', <<<'CSS'
code[class*="language-"] { color: #ccc; }
.token.keyword { color: #cc99cd; }
.token.number { color: #f08d49; }
CSS);

$theme = PrismThemeAdapter::fromFile('prism-tomorrow.css', isDark: true);
$highlighter = new Highlighter($theme);

echo $highlighter->highlight('const answer = 42;', 'javascript');
```

```html
<pre class="alto-highlight language-javascript"><code class="language-javascript"><span class="token keyword">const</span> <span class="token variable">answer</span> <span class="token operator">=</span> <span class="token number">42</span><span class="token punctuation">;</span></code></pre>
```

The stylesheet is the content of the file, unchanged.

## TextMate

`TextMateThemeAdapter` reads a `.tmTheme` file, the PList XML of TextMate,
Sublime Text, and many editor themes. It maps the TextMate scopes it knows to
Alto scopes, and builds `alto-tm-*` classes with the colors, bold, italic,
and underline of each. It needs the SimpleXML extension.

```php
use Alto\Code\Highlight\Adapter\TextMateThemeAdapter;
use Alto\Code\Highlight\Highlighter;

file_put_contents('monokai.tmTheme', <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<plist version="1.0">
<dict>
  <key>name</key><string>Monokai</string>
  <key>settings</key>
  <array>
    <dict><key>settings</key><dict><key>background</key><string>#272822</string><key>foreground</key><string>#F8F8F2</string></dict></dict>
    <dict><key>scope</key><string>keyword</string><key>settings</key><dict><key>foreground</key><string>#F92672</string></dict></dict>
    <dict><key>scope</key><string>string</string><key>settings</key><dict><key>foreground</key><string>#E6DB74</string></dict></dict>
  </array>
</dict>
</plist>
XML);

$theme = TextMateThemeAdapter::fromFile('monokai.tmTheme', isDark: true);
$highlighter = new Highlighter($theme);

echo $theme->getStylesheet().PHP_EOL;
echo $highlighter->highlight("SELECT * FROM users WHERE name = 'Ada';", 'sql');
```

```html
.alto-tm-keyword { color: #F92672; }
.alto-tm-string { color: #E6DB74; }
<pre class="alto-highlight language-sql"><code class="language-sql"><span class="alto-tm-keyword">SELECT</span> <span class="alto-tm-operator">*</span> <span class="alto-tm-keyword">FROM</span> <span class="alto-tm-variable">users</span> <span class="alto-tm-keyword">WHERE</span> <span class="alto-tm-variable">name</span> <span class="alto-tm-operator">=</span> <span class="alto-tm-string">&#039;Ada&#039;</span><span class="alto-tm-punctuation">;</span></code></pre>
```

The stylesheet holds the scoped rules only: the global background and
foreground of the theme leave it. Add your own rule for the container, such
as `.alto-highlight { background: #272822; color: #F8F8F2; }`.

## Dark and light

The `isDark` flag sets what `isDark()` returns; the adapter reads no color
to guess it. Pass the value that matches the theme file.

## Themes from a CDN

The constructors of `HighlightJsThemeAdapter` and `PrismThemeAdapter` also
take a theme name without a file, such as `new PrismThemeAdapter('okaidia')`.
They then download the theme from a CDN, and fall back to a CSS `@import` of
its URL when the download fails. The stylesheet then depends on the network
at render time: prefer `fromFile()` for production and static builds.

## Limits and failures

- `fromFile()` throws `InvalidArgumentException` when the path is empty,
  missing, not a file, or not readable: `Theme file does not exist:
  "missing.css".`
- `TextMateThemeAdapter` throws `InvalidArgumentException` when the file is
  not valid XML.
- An adapter changes the classes and the stylesheet only: the languages,
  the escaping, and the line number classes stay those of the highlighter.
