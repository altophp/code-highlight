# Languages

The default registry contains 32 languages. Pass the identifier in the
**Identifier** column to `Highlighter::highlight()`.

Identifiers are case-insensitive after trimming. Bash, Kotlin, C, C++ and
reStructuredText accept aliases, listed under [Aliases](#aliases). Other
languages have no short aliases: use `javascript`, not `js`; `typescript`, not
`ts`; `yaml`, not `yml`; and `csharp`, not `cs`.

Read [Embedded languages](languages/embedded.md) for HTML, SVG, Markdown, and
Twig delegation. Read [C](languages/c.md), [C++](languages/cpp.md) and
[Kotlin](languages/kotlin.md) for the constructs these parsers recognize, and
[TOML](languages/toml.md) and [reStructuredText](languages/rst.md) for the
scopes emitted for those documents.

## Default registry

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

The source files above are the canonical compact documentation examples.
See [Examples](examples.md) for generated previews.

## Aliases

| Alias | Identifier |
|---|---|
| `sh`, `zsh` | `bash` |
| `kt`, `kts` | `kotlin` |
| `h` | `c` |
| `c++`, `cc`, `cxx`, `hpp`, `hxx` | `cpp` |
| `rest` | `http` |

The `zsh` alias highlights input with the Bash grammar, so zsh-only syntax,
such as parameter flags like `${(f)var}` or glob qualifiers like `*(.)`, is not
specifically recognized. `h` resolves to C rather than C++;
[C header files](languages/c.md#header-files) explains why. A language
registered with the same identifier as an alias takes precedence over the
alias.

## PHP snippets without an opening tag

Selecting `php` parses PHP from the first byte, including when the opening tag
is omitted:

```php
$html = $highlighter->highlight(
    '$total = array_sum($prices);',
    'php',
);
```

Any synthetic context required by PHP's native tokenizer is absent from the
returned stream, so text, byte offsets, lines, and columns describe the exact
source supplied by the caller.

The historical `php-snippet` identifier remains a compatibility alias for
`php`; it is not a separate registered language. New code should use `php`.

## Register a custom language

Custom parsers implement `LanguageInterface` and return a `ParsedStream`:

```php
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;

final class MyLanguage implements LanguageInterface
{
    public function getIdentifier(): string
    {
        return 'my-language';
    }

    public function parse(string $code): ParsedStream
    {
        return new ParsedStream([
            new ParsedToken($code, Scope::MarkupText),
        ]);
    }
}

$highlighter->registerLanguage(new MyLanguage());
```

Registering an existing identifier replaces that parser on the highlighter
instance. Theme authors style the generic semantic scopes emitted by parsers;
see [Creating a theme](themes/creating.md).

## Extension contract

Custom parsers implement `LanguageInterface` and return a `ParsedStream` made
of `ParsedToken` values. `StreamBuilder`, `TokenType`, and `Scope` are
supported building blocks. `Languages::getDefaultLanguages()` returns the
built-in registry, and `Languages::getDefaultAliases()` returns the built-in
aliases.

Token texts must rebuild the parsed code exactly, in source order. Parsers do
not need to compute token positions: `CodeParser` assigns `offset`, `line`, and
`column` from the token texts. If a token text differs from the source at its
expected position, that token and the following ones keep the positions set by
the parser.

Embedded parsers use `EmbeddedLanguageCapable`, `EmbeddedLanguageContext`, and
the public types under `Alto\Code\Highlight\Embedded`. Their documented
constructors and methods follow the same compatibility promise described in
[Compatibility](compatibility.md).
