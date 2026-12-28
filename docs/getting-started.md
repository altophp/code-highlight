# Getting started

This tour builds a web page that shows one highlighted PHP class, in three
steps: highlight the code, save the theme stylesheet, and write the page.

## Highlight the code

A highlighter holds a theme. `highlight()` takes the source and a language
identifier, and returns the code block as escaped HTML, described in
[Highlight code](highlight-code.md):

```php
<?php

declare(strict_types=1);

require __DIR__.'/vendor/autoload.php';

use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\AltoTheme;

$theme = new AltoTheme();
$highlighter = new Highlighter($theme);

$code = <<<'PHP'
final class Greeting
{
    public function to(string $name): string
    {
        return "Hello, {$name}";
    }
}
PHP;

$codeBlock = $highlighter->highlight($code, 'php');

echo $codeBlock.PHP_EOL;
```

```html
<pre class="alto-highlight language-php"><code class="language-php"><span class="alto-keyword">final</span> <span class="alto-keyword">class</span> <span class="alto-type">Greeting</span>
<span class="alto-punctuation">{</span>
    <span class="alto-keyword">public</span> <span class="alto-keyword">function</span> <span class="alto-function">to</span><span class="alto-punctuation">(</span><span class="alto-type">string</span> <span class="alto-variable">$name</span><span class="alto-punctuation">)</span><span class="alto-punctuation">:</span> <span class="alto-type">string</span>
    <span class="alto-punctuation">{</span>
        <span class="alto-keyword">return</span> <span class="alto-punctuation">&quot;</span><span class="alto-string">Hello, </span><span class="alto-punctuation">{</span><span class="alto-variable">$name</span><span class="alto-punctuation">}</span><span class="alto-punctuation">&quot;</span><span class="alto-punctuation">;</span>
    <span class="alto-punctuation">}</span>
<span class="alto-punctuation">}</span></code></pre>
```

## Save the stylesheet

The theme's stylesheet colors those classes. One stylesheet serves every code
block of the page, so save it once as a CSS file. [Themes](themes.md) lists
the other built-in themes:

```php
// Continued from the previous snippet.

file_put_contents('highlight.css', $theme->getStylesheet());

echo strtok($theme->getStylesheet(), "\n").PHP_EOL;
```

```text
/* Alto Theme (Alto Dark) */
```

## Write the page

The page links the stylesheet and inserts the code block as it is: the
highlighter has already escaped the source. The example prints the page up to
the code block:

```php
// Continued from the previous snippet.

$page = <<<HTML
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Greeting</title>
    <link rel="stylesheet" href="highlight.css">
</head>
<body>
{$codeBlock}
</body>
</html>
HTML;

file_put_contents('greeting.html', $page);

echo strstr($page, '<pre', true);
```

```html
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Greeting</title>
    <link rel="stylesheet" href="highlight.css">
</head>
<body>
```

Open `greeting.html` in a browser: the class shows on a dark background, with
keywords, types, and strings in their own colors.
