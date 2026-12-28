# reStructuredText

The `rst` parser highlights [reStructuredText](https://docutils.sourceforge.io/rst.html)
documents, including the Sphinx roles and directives used by Python, PHP, and
Symfony documentation.

```php
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\AltoTheme;

$highlighter = new Highlighter(new AltoTheme());
$source = <<<'RST'
Installation
============

Run ``composer require alto/code-highlight``, then read :ref:`usage`.

.. code-block:: php

   echo $highlighter->highlight($source, 'php');
RST;

$html = $highlighter->highlight($source, 'rst');
```

The parser reads the document line by line and groups the lines of a
paragraph, so inline markup that wraps onto the next line keeps its scope.

## Emitted scopes

| reStructuredText construct | Scope | Example |
|---|---|---|
| Section titles with their underline and overline (inline markup in a title keeps its own scope) | `Scope::SectionName` | `Installation`, `=====` |
| Transitions, table borders and separators | `Scope::Punctuation` | `----`, `+---+`, `\|` |
| Emphasis and strong emphasis text | `Scope::Keyword` | `text` in `*text*`, `**text**` |
| Inline literals, literal blocks, doctest blocks, literal directive bodies | `Scope::String` | ` ``code`` ` |
| Interpreted text, hyperlink, footnote, and citation references | `Scope::AttributeValue` | `text` in `` `text` ``, `name_`, `[1]_` |
| Roles | `Scope::FunctionCall` | `:ref:`, `:py:func:` |
| Substitution references and definitions | `Scope::Variable` | `name` in `\|name\|` |
| Field names and directive options | `Scope::AttributeName` | `:Author:`, `:linenos:` |
| Hyperlink target names, inline targets, footnote and citation labels | `Scope::AttributeName` | `python` in `.. _python:`, `1` in `.. [1]` |
| Inline markup delimiters (except inline literals), reference suffixes, explicit markup start and `::` markers | `Scope::Punctuation` | `*`, `` ` ``, `\|`, `[`, `]_`, `<`, `>`, `_`, `..`, `::` |
| Directive names | `Scope::Keyword` | `note`, `code-block` |
| Directive arguments and hyperlink target URLs | `Scope::AttributeValue` | `php`, `https://example.com` |
| Bullet and enumerated list markers | `Scope::TagName` | `-`, `*`, `1.`, `#.`, `(a)` |
| Comments | `Scope::Comment` | `.. note to editors` |
| Other text | `Scope::MarkupText` | |

## Directives

The body of `code-block`, `code`, `sourcecode`, and `raw` is highlighted with
the language named in the argument, as Markdown does for fenced code blocks.
An unknown or missing language, and the body of `math`, use `Scope::String`.
The bodies of other directives, such as `note` or `warning`, are parsed as
reStructuredText.

## Inline markup

Inline markup follows the docutils recognition rules: a start-string must
follow whitespace or an opening punctuation character and precede a
non-whitespace character, and an end-string must do the reverse. `2 * 3 * 4`,
`snake_case`, and `\*escaped\*` stay plain text. Standalone URIs are plain text
too, and markup characters inside them are not inline markup.

## Invalid input

The parser does not validate documents. Invalid input never throws, and the
returned stream always reproduces the source exactly:

- Unclosed inline markup is plain text.
- An underline shorter than four characters and shorter than its title is
  plain text, as in docutils.
- An explicit markup block that is not a directive, target, footnote,
  citation, or substitution definition is a comment.
