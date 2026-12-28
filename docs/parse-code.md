# Parse code

Parsing splits source code into tokens, each with its text, its scope (the
role the text plays, such as a function definition or a string), and its
position. Use it to build your own output or to inspect code, without a
theme or HTML.

```php
use Alto\Code\Highlight\CodeParser;

$stream = (new CodeParser())->parse('$total = array_sum($prices);', 'php');

foreach ($stream->withoutWhitespace() as $token) {
    printf("%-10s %s\n", $token->text, $token->scope->value);
}
```

```text
$total     variable
=          operator
array_sum  function.call
(          punctuation
$prices    variable
)          punctuation
;          punctuation
```

`CodeParser` reads the same languages and identifiers as the highlighter, and
hands embedded code to its own parser in the same way. `Highlighter` uses it
to build its HTML.

## Tokens

`parse()` returns a `ParsedStream` of `ParsedToken`, in source order. A
token has these public read-only properties:

- `text` (string): the exact source text of the token.
- `scope` (`Scope`): the role of the text; `$token->scope->value` gives the
  name a theme maps, such as `function.call`.
- `offset` (int): the byte offset where the token starts, from 0.
- `line` (int): the line number, from 1; each `\n` starts a new line.
- `column` (int): the byte offset from the start of the line, from 0.

The texts of all tokens, joined, give back the source byte for byte:
`$stream->toString()` returns the code you passed, whitespace and comments
included.

### Find tokens by scope

`filterByScope()` returns a new stream with the tokens of the scopes you
list. Here, every function a PHP file defines or calls, with its position:

```php
use Alto\Code\Highlight\CodeParser;
use Alto\Code\Highlight\Scope;

$code = <<<'PHP'
function total(array $prices): int
{
    return array_sum($prices);
}

echo total([3, 4]);
PHP;

$stream = (new CodeParser())->parse($code, 'php');

foreach ($stream->filterByScope(Scope::FunctionDefinition, Scope::FunctionCall) as $token) {
    printf("%-9s %-19s line %d, column %d\n", $token->text, $token->scope->value, $token->line, $token->column);
}
```

```text
total     function.definition line 1, column 9
array_sum function.call       line 3, column 11
total     function.call       line 6, column 5
```

The stream offers other filters that return a new stream:
`withoutWhitespace()` and `withoutComments()` drop those tokens, and
`slice()` keeps a range. `find()` returns the first token a callback
accepts, or `null`; `findAll()` returns them all as a list.

### Positions in embedded code

Tokens of an embedded language, such as CSS inside HTML, take their position
in the whole source, never in the embedded fragment:

```php
use Alto\Code\Highlight\CodeParser;

$code = "<style>\nb { color: red; }\n</style>";

$red = (new CodeParser())->parse($code, 'html')->find(
    static fn ($token): bool => 'red' === $token->text,
);

echo "offset {$red->offset}, line {$red->line}, column {$red->column}";
```

```text
offset 19, line 2, column 11
```

For PHP without an opening tag, the positions count from the first byte you
passed, as in [Highlight code](highlight-code.md#php-without-an-opening-tag).

## Parser setup

The constructor takes the same optional arguments as `Highlighter`, without
the theme:

- `embeddedRegistry` (`EmbeddedLanguageRegistry|null`, `null`): which
  languages a host hands to another parser.
- `languages` (`list<LanguageInterface>|null`, `null`): the parsers to use;
  `null` gives the 32 built-in languages.

`registerLanguage()` adds or replaces one parser, and `setEmbeddingEnabled()`
turns one host and target pair off or on, as described in
[Embedded languages](languages/embedded.md#turn-a-pair-off).

## Limits and failures

- Throws `Alto\Code\Highlight\Exception\LanguageNotFoundException` when the
  identifier matches no language and no alias.
- Built-in parsers set the scope of each token and leave its `type` as
  `TokenType::Unknown`: select tokens by scope.
