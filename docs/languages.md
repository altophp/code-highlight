# Languages

Each language has its own parser, selected by a lowercase identifier: `php`,
`html`, `kotlin`. The parser gives each token a scope by its role, so a
function definition, a call, and a type reference get different classes in
any language.

```php
use Alto\Code\Highlight\Language\Languages;

$identifiers = array_map(
    static fn ($language): string => $language->getIdentifier(),
    Languages::getDefaultLanguages(),
);
sort($identifiers);

echo count($identifiers).PHP_EOL;
echo wordwrap(implode(' ', $identifiers), 64);
```

```text
32
bash c cpp csharp css diff dockerfile dotenv go html http ini
java javascript json kotlin makefile markdown php python rst
ruby rust scss sql svg swift toml twig typescript xml yaml
```

Pass the identifier to `highlight()`, `highlightAnsi()`, or `parse()`. Each
language has a sample file in `examples/languages/`, named after its
identifier.

## Default languages

Each language, with the sample file its examples come from:

<!-- altophp.com builds one page per language from this table: keep its six columns and their order. -->

| Language | Identifier | Category | Typical extension | Parsing focus | Example |
|---|---|---|---|---|---|
| Bash | `bash` | Shell | `.sh` | Shell keywords, built-ins, variables, strings, here-docs, command substitution, and arithmetic expansion | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/bash.sh) |
| C | `c` | Programming | `.c` | Two-pass definitions, typedefs, macros, and preprocessor directives | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/c.c) |
| C# | `csharp` | Programming | `.cs` | Two-pass definitions, calls, type references, and interpolated or raw strings | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/csharp.cs) |
| C++ | `cpp` | Programming | `.cpp` | C plus namespaces, templates, concepts, attributes, and raw strings | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/cpp.cpp) |
| CSS | `css` | Stylesheet | `.css` | Selectors, nesting, declarations, values, comments, and at-rule preludes | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/css.css) |
| Diff | `diff` | Change | `.diff` | File headers, hunks, added lines, and removed lines | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/diff.diff) |
| Dockerfile | `dockerfile` | Build | `Dockerfile` | Instructions, modifiers, variables, strings, and comments | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/dockerfile.Dockerfile) |
| dotenv | `dotenv` | Configuration | `.env` | Assignments, `export`, references, quoted and multi-line values, and comments | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/dotenv.env) |
| Go | `go` | Programming | `.go` | Two-pass functions, methods, receivers, and type references | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/go.go) |
| HTML | `html` | Markup | `.html` | Tags, attributes, text, and embedded CSS, JavaScript, TypeScript, or JSON | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/html.html) |
| HTTP | `http` | Protocol | `.http` | Request or response lines, headers, and body text | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/http.http) |
| INI | `ini` | Configuration | `.ini` | Sections, assignments, typed values, references, and comments | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/ini.ini) |
| Java | `java` | Programming | `.java` | Two-pass definitions, calls, types, record components, and brace context | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/java.java) |
| JavaScript | `javascript` | Programming | `.js` | Declarations, calls, class references, literals, templates, and regular expressions | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/javascript.js) |
| JSON | `json` | Data | `.json` | Object keys, strings, numbers, booleans, and null | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/json.json) |
| Kotlin | `kotlin` | Programming | `.kt` | Two-pass declarations, soft keywords, string templates, and lambdas | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/kotlin.kt) |
| Makefile | `makefile` | Build | `.mk` | Rules, assignments, functions, directives, and shell recipes | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/makefile.mk) |
| Markdown | `markdown` | Markup | `.md` | Blocks, inline markup, and registered fenced languages | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/markdown.md) |
| PHP | `php` | Programming | `.php` | Two-pass semantic definitions, calls, types, and variables | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/php.php) |
| Python | `python` | Programming | `.py` | Two-pass function and class definitions, calls, and references | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/python.py) |
| reStructuredText | `rst` | Markup | `.rst` | Section titles, inline markup, roles, directives, and code-block languages | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/rst.rst) |
| Ruby | `ruby` | Programming | `.rb` | Two-pass definitions, calls, constants, variables, and regular expressions | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/ruby.rb) |
| Rust | `rust` | Programming | `.rs` | Two-pass definitions, calls, types, lifetimes, and macros | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/rust.rs) |
| SCSS | `scss` | Stylesheet | `.scss` | CSS rules plus variables, nesting, mixins, control directives, maps, and interpolation | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/scss.scss) |
| SQL | `sql` | Data | `.sql` | Keywords, functions, identifiers, literals, and comments | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/sql.sql) |
| SVG | `svg` | Markup | `.svg` | XML-style markup plus embedded CSS or JavaScript | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/svg.svg) |
| Swift | `swift` | Programming | `.swift` | Two-pass definitions, calls, types, attributes, and variables | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/swift.swift) |
| TOML | `toml` | Configuration | `.toml` | Tables, dotted keys, strings, numbers, dates, arrays, and inline tables | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/toml.toml) |
| Twig | `twig` | Templating | `.twig` | Tags, filters, functions, tests, and operators, with embedded HTML by default | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/twig.twig) |
| TypeScript | `typescript` | Programming | `.ts` | JavaScript plus types, class references, interfaces, enums, and decorators | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/typescript.ts) |
| XML | `xml` | Markup | `.xml` | Tags, attributes, processing instructions, and CDATA | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/xml.xml) |
| YAML | `yaml` | Data | `.yaml` | Block and flow mappings, sequences, anchors, aliases, values, and comments | [Source](https://github.com/altophp/code-highlight/blob/main/examples/languages/yaml.yaml) |

Each language has a page with its sample highlighted in every theme. The
pages of [C](languages/c.md), [C++](languages/cpp.md),
[Kotlin](languages/kotlin.md), [reStructuredText](languages/rst.md), and
[TOML](languages/toml.md) add notes on the rules their parsers follow.

## Aliases

Some languages also answer to the names of their file extensions or
dialects:

| Alias | Language |
| --- | --- |
| `sh`, `zsh` | `bash` |
| `h` | `c` |
| `c++`, `cc`, `cxx`, `hpp`, `hxx` | `cpp` |
| `rest` | `http` |
| `kt`, `kts` | `kotlin` |
| `php-snippet` | `php` |

An alias gives the same result as its language, with the language's CSS
class: `kt` renders `language-kotlin`. `Languages::getDefaultAliases()`
returns this list.

- `zsh` reads the source with the Bash grammar: zsh-only syntax, such as
  `${(f)var}` or `*(.)`, highlights as Bash would.
- `h` resolves to C; pass `cpp` for a C++ header, as
  [C header files](languages/c.md#header-files) explains.
- A language registered under an alias's name takes precedence over the
  alias.

Use `javascript`, `typescript`, `yaml` and `csharp` in full. An unregistered
name raises `Alto\Code\Highlight\Exception\LanguageNotFoundException`.
See [User-supplied languages](highlight-code.md#user-supplied-languages)
for a plain-text fallback.

## Custom languages

A language is a class that implements `LanguageInterface`: `getIdentifier()`
returns its identifier, and `parse()` returns a `ParsedStream` of tokens.
`registerLanguage()` adds it to a highlighter or a parser:

```php
use Alto\Code\Highlight\CodeParser;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;

final class LogLanguage implements LanguageInterface
{
    public function getIdentifier(): string
    {
        return 'log';
    }

    public function parse(string $code): ParsedStream
    {
        $tokens = [];
        $parts = preg_split('/(ERROR|INFO)/', $code, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY);

        foreach ($parts as $part) {
            $tokens[] = new ParsedToken($part, match ($part) {
                'ERROR' => Scope::DiagnosticError,
                'INFO' => Scope::DiagnosticInfo,
                default => Scope::MarkupText,
            });
        }

        return new ParsedStream($tokens);
    }
}

$parser = new CodeParser();
$parser->registerLanguage(new LogLanguage());

foreach ($parser->parse("ERROR disk full\nINFO retrying", 'log') as $token) {
    printf("%s %s, line %d\n", json_encode($token->text), $token->scope->value, $token->line);
}
```

```text
"ERROR" diagnostic.error, line 1
" disk full\n" markup.text, line 1
"INFO" diagnostic.info, line 2
" retrying" markup.text, line 2
```

The parser contract:

- The token texts, joined in order, must give back the source exactly.
- The parser leaves positions out: `CodeParser` sets `offset`, `line`, and
  `column` from the token texts. When a text differs from the source at its
  place, that token and the ones after it keep the positions the parser set.
- Return a lowercase identifier: the highlighter lowercases the identifier
  it receives before it looks the language up.
- Registering an identifier that exists replaces that parser, on this
  highlighter or parser only.

A theme styles the scopes a parser emits; [Creating a
theme](themes/creating.md) lists them. A language that hands parts of its
source to other parsers also implements `EmbeddedLanguageCapable`, as the
[embedded languages](languages/embedded.md) do.

When passing a `languages` list to `Highlighter` or `CodeParser`, use one
`LanguageInterface` implementation per entry. Any other type raises
`InvalidArgumentException`.
