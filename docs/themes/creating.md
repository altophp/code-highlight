# Creating a theme

A theme is a class that implements `ThemeInterface`: it gives each scope a
CSS class, and returns the stylesheet that colors those classes. Write one to
match the colors of your site, or to group scopes your own way.

## Scopes and classes

A scope names the role a piece of code plays in any language:
`function.definition` for the name in `function total()`, `def total():`, or
`fun total()`. The `Scope` enum lists the 49 scopes, and a theme styles roles
without knowing which parser produced them.

`getCssClasses()` returns an array keyed by scope value, such as
`'function.definition'`, whose values are class names. Several scopes can
share a class. Give the classes a prefix of your own, such as `ocean-`: it
keeps them apart from the classes of your application.

## A complete theme

This theme maps every scope to one of 18 classes, styles the
`.alto-highlight` container, and styles the line number classes:

```php
use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\ThemeInterface;

final class OceanTheme implements ThemeInterface
{
    public function getName(): string
    {
        return 'Ocean Dark';
    }

    public function isDark(): bool
    {
        return true;
    }

    public function getCssClasses(): array
    {
        $classes = [];

        foreach (Scope::cases() as $scope) {
            $classes[$scope->value] = match ($scope) {
                Scope::Comment,
                Scope::CommentDocblock,
                Scope::CommentTask => 'ocean-comment',

                Scope::Keyword,
                Scope::KeywordDeclaration,
                Scope::KeywordOperator,
                Scope::KeywordControl,
                Scope::StorageModifier => 'ocean-keyword',

                Scope::String,
                Scope::StringInterpolated,
                Scope::StringTemplateExpression,
                Scope::RegExp,
                Scope::AttributeValue,
                Scope::TagAttributeValue => 'ocean-string',

                Scope::Number,
                Scope::Boolean,
                Scope::Null,
                Scope::Constant,
                Scope::BuiltInConstant,
                Scope::EnumCase,
                Scope::SupportConstant => 'ocean-literal',

                Scope::Variable,
                Scope::VariableParameter,
                Scope::VariableProperty,
                Scope::VariableThis => 'ocean-variable',

                Scope::NamespaceName,
                Scope::TypeDefinition,
                Scope::TypeReference,
                Scope::BuiltInType,
                Scope::SupportType => 'ocean-type',

                Scope::FunctionDefinition,
                Scope::FunctionCall,
                Scope::FunctionBuiltin,
                Scope::SupportFunction => 'ocean-function',

                Scope::AttributeName,
                Scope::TagAttributeName => 'ocean-attribute',

                Scope::TagName,
                Scope::SectionName => 'ocean-tag',

                Scope::DiffAdded => 'ocean-added',
                Scope::DiffRemoved,
                Scope::DiagnosticError => 'ocean-error',
                Scope::DiffChanged,
                Scope::DiagnosticWarning => 'ocean-warning',
                Scope::DiagnosticInfo => 'ocean-info',
                Scope::Meta => 'ocean-meta',
                Scope::Operator => 'ocean-operator',
                Scope::Punctuation => 'ocean-punctuation',
                Scope::MarkupText => 'ocean-markup',
                Scope::Whitespace => 'ocean-default',
            };
        }

        return $classes;
    }

    public function getStylesheet(): string
    {
        return <<<'CSS'
.alto-highlight {
    margin: 0;
    padding: 1rem;
    overflow-x: auto;
    border-radius: 0.5rem;
    background: #0b1724;
    color: #d8e6f3;
    font: 0.875rem/1.55 ui-monospace, SFMono-Regular, Menlo, monospace;
    tab-size: 4;
}

.alto-highlight code {
    font: inherit;
}

.alto-highlight .ocean-default,
.alto-highlight .ocean-punctuation,
.alto-highlight .ocean-markup { color: #d8e6f3; }
.alto-highlight .ocean-comment { color: #7890a6; font-style: italic; }
.alto-highlight .ocean-keyword { color: #c792ea; }
.alto-highlight .ocean-string { color: #addb67; }
.alto-highlight .ocean-literal { color: #f78c6c; }
.alto-highlight .ocean-variable { color: #82aaff; }
.alto-highlight .ocean-type { color: #ffcb6b; }
.alto-highlight .ocean-function { color: #7fdbca; }
.alto-highlight .ocean-attribute { color: #89ddff; }
.alto-highlight .ocean-tag { color: #f07178; }
.alto-highlight .ocean-added { color: #addb67; }
.alto-highlight .ocean-error { color: #ff5370; }
.alto-highlight .ocean-warning { color: #ffcb6b; }
.alto-highlight .ocean-info { color: #82aaff; }
.alto-highlight .ocean-meta { color: #c792ea; }
.alto-highlight .ocean-operator { color: #89ddff; }

.alto-highlight .alto-line-number {
    display: inline-block;
    width: 3rem;
    color: #60788e;
    user-select: none;
}

.alto-highlight .alto-line-number.alto-highlighted {
    color: #ffcb6b;
    font-weight: 700;
}
CSS;
    }
}

echo count((new OceanTheme())->getCssClasses());
```

```text
49
```

The `match` lists every case of `Scope`: when a later release adds a scope,
it throws `UnhandledMatchError`, and you know which scope to place.

Use it as a built-in theme:

```php
// Continued from the previous snippet.

use Alto\Code\Highlight\Highlighter;

$highlighter = new Highlighter(new OceanTheme());

echo PHP_EOL.$highlighter->highlight('<?php echo "<script>";', 'php', lineNumbers: true, highlightLines: [1]);
```

```html
<pre class="alto-highlight language-php"><code class="language-php"><span class="alto-line-number alto-highlighted">   1</span> <span class="ocean-meta">&lt;?php </span><span class="ocean-keyword">echo</span> <span class="ocean-string">&quot;&lt;script&gt;&quot;</span><span class="ocean-punctuation">;</span></code></pre>
```

The source stays escaped, the tokens take the `ocean-` classes, and the
line number keeps its structural classes.

## The contract

`ThemeInterface` has four methods:

- `getName()`: the name shown to people, such as `Ocean Dark`.
- `isDark()`: `true` for a dark background.
- `getCssClasses()`: a class for each scope value. A scope missing from the
  array gets the `alto-default` class. A scope mapped to `''` stays plain
  text, without a `<span>`; whitespace always does.
- `getStylesheet()`: the CSS for those classes and for the `.alto-highlight`
  container.

The [terminal output](../terminal.md) reads the same stylesheet: keep colors
in hexadecimal or `rgb()` so they reach the terminal too.

## Review the theme

Check, in a browser:

- the contrast of every color against the background;
- a long line, and the horizontal scroll of `.alto-highlight`;
- line numbers, and highlighted line numbers;
- markup, strings, comments, definitions, calls, and diff lines.

The sample files of `examples/languages/` give stable inputs for each
language, and [Examples](../examples.md) shows them in the built-in themes.
