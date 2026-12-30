# Getting started

Create a web page that displays a PHP class in the Alto Dark theme.
After [installation](installation.md), save this script as `highlight.php`
next to `vendor/`.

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

file_put_contents(__DIR__.'/highlight.css', $theme->getStylesheet());
file_put_contents(__DIR__.'/greeting.html', $page);

echo "Created greeting.html and highlight.css\n";
```

Run `php highlight.php` in the project directory. The script prints this line.

```text
Created greeting.html and highlight.css
```

Open `greeting.html` in a browser. The theme gives `class`, `Greeting` and
the greeting string distinct colors.

## Highlight more code

`highlight()` escapes the source and wraps it in a `<pre>` block. Insert
the returned HTML directly into the page. Reuse the same highlighter and
stylesheet for every block, passing the [language identifier](languages.md)
for each one.

See [Highlight code](highlight-code.md#line-numbers) to add line numbers
or [Themes](themes.md) to change the colors.
