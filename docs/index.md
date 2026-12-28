# ALTO Code Highlight

ALTO Code Highlight turns source code into HTML for a web page or ANSI
text for a terminal. Its 32 language parsers distinguish function definitions
from calls and can highlight embedded code, such as JavaScript inside HTML.

```php
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\AltoTheme;

$highlighter = new Highlighter(new AltoTheme());

echo $highlighter->highlight('<?php echo "Hello";', 'php');
```

```html
<pre class="alto-highlight language-php"><code class="language-php"><span class="alto-constant">&lt;?php </span><span class="alto-keyword">echo</span> <span class="alto-string">&quot;Hello&quot;</span><span class="alto-punctuation">;</span></code></pre>
```

Use `$highlighter->getTheme()->getStylesheet()` to style the HTML. Choose
from 26 built-in variants or reuse a Highlight.js, Prism, or TextMate theme.

## Documentation

- [Installation](installation.md): requirements, install, verify.
- [Getting started](getting-started.md): highlight a block, save its
  stylesheet, and render a page.

## Highlighting

- [Highlight code](highlight-code.md): the HTML output, line numbers, and
  unknown languages.
- [Parse code](parse-code.md): tokens, scopes, and positions without HTML.
- [Terminal output](terminal.md): ANSI colors for console commands.
- [Compatibility](compatibility.md): what the 1.x releases keep stable.

## Languages

- [Languages](languages.md): the 32 languages, their identifiers and aliases.
- [Embedded languages](languages/embedded.md): CSS and JavaScript in HTML,
  code in Markdown fences, blocks in Twig.

## Themes

- [Themes](themes.md): the built-in themes and their stylesheets.
- [Examples](examples.md): previews of five languages in four themes.
