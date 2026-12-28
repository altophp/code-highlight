# TOML

The `toml` parser highlights [TOML v1.0.0](https://toml.io/en/v1.0.0)
documents such as `Cargo.toml`, `pyproject.toml`, and application settings.

```php
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\AltoTheme;

$highlighter = new Highlighter(new AltoTheme());
$source = <<<'TOML'
[package]
name = "alto"
released = 2026-09-14
features = ["cli", { name = "themes", default = true }]
TOML;

$html = $highlighter->highlight($source, 'toml');
```

The parser reads the whole document in one pass, so multi-line strings and
multi-line arrays keep their scopes across line breaks.

## Emitted scopes

| TOML construct | Scope | Example |
|---|---|---|
| Comment | `Scope::Comment` | `# note` |
| Table and array-of-tables key segments | `Scope::SectionName` | `servers`, `"tater.man"` |
| Header brackets, dots, commas, array and inline table delimiters | `Scope::Punctuation` | `[[`, `]]`, `.`, `,`, `{`, `}` |
| Bare, quoted, and dotted key segments | `Scope::AttributeName` | `name`, `"key with spaces"`, `site."google.com"` |
| Key/value separator | `Scope::Operator` | `=` |
| Basic, literal, and multi-line strings | `Scope::String` | `"a\tb"`, `'C:\path'`, `"""..."""`, `'''...'''` |
| Integers and floats | `Scope::Number` | `+99`, `0xdead_beef`, `0o755`, `0b1101`, `6.626e-34`, `-inf`, `nan` |
| Date-times, dates, and times | `Scope::Number` | `1979-05-27T07:32:00-08:00`, `1979-05-27`, `07:32:00` |
| Booleans | `Scope::Boolean` | `true`, `false` |
| Unrecognized bare values | `Scope::MarkupText` | `value` in `key = value` |

Keys always use `Scope::AttributeName`, including keys that look like values
such as `true = 1` or `3.14159 = "pi"`.

## Strings

Multi-line basic strings honor escapes: `\"""` inside `"""..."""` does not end
the string, and a line-ending backslash stays part of the same token. Up to two
quote characters directly before the closing delimiter belong to the content,
as the specification allows. Literal strings ignore backslashes.

Escape sequences are part of the string token. They do not receive a separate
scope.

## Invalid input

The parser does not validate documents. Invalid input never throws, and the
returned stream always reproduces the source exactly:

- An unterminated basic or literal string ends at the line break.
- An unterminated multi-line string runs to the end of the input.
- A bare value that is not a number, date, or boolean uses
  `Scope::MarkupText`.

Some TOML 1.1 additions are accepted because the parser is lenient: dates and
times without seconds, line breaks and trailing commas in inline tables, and
non-ASCII bare keys.
