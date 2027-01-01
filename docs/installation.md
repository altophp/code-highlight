# Installation

Use PHP 8.4 or later with `mbstring` and `tokenizer`. To import TextMate
themes, enable `SimpleXML` as well.

```bash
composer require alto/code-highlight
```

## Verify the installation

Run `composer check-platform-reqs` to check the PHP version and extensions
available on the command line. Then save this as `verify.php` next to `vendor/`.

```php
<?php

require __DIR__.'/vendor/autoload.php';

use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\AltoTheme;

$highlighter = new Highlighter(new AltoTheme());

echo $highlighter->getTheme()->getName();
```

Run `php verify.php`. The script prints the name of the selected theme.

```text
Alto Dark
```

[Getting started](getting-started.md) uses this theme to render a PHP class.
