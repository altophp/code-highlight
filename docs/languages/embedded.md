# Embedded languages

Some languages hold code of another: CSS in an HTML `<style>` element, PHP in
a Markdown fence, HTML in a Twig template. The host parser hands that code to
the target parser, and the result stays one code block, with one theme.

```php
use Alto\Code\Highlight\CodeParser;

$stream = (new CodeParser())->parse('<style>.notice { color: red; }</style>', 'html');

foreach ($stream->withoutWhitespace() as $token) {
    printf("%-8s %s\n", $token->text, $token->scope->value);
}
```

```text
<        tag.name
style    tag.name
>        tag.name
.notice  tag.name
{        punctuation
color    attribute.name
:        punctuation
red      attribute.value
;        punctuation
}        punctuation
</       tag.name
style    tag.name
>        tag.name
```

The tag takes the scopes of HTML; its content takes the scopes of CSS.
Token positions count from the start of the whole source, as in
[Parse code](../parse-code.md#positions-in-embedded-code).

## Built-in hosts

| Host | Embedded content | Target |
| --- | --- | --- |
| `html` | `<style>` content | `css` |
| `html` | `<script>` declared as JSON data | `json` |
| `html` | `<script>` declared as TypeScript | `typescript` |
| `html` | Other `<script>` content | `javascript` |
| `svg` | `<style>` content | `css` |
| `svg` | `<script>` content | `javascript` |
| `markdown` | Fenced code with a language identifier | That language |
| `rst` | `code-block`, `code`, `sourcecode`, and `raw` bodies | That language |
| `twig` | Template text outside Twig delimiters | `html` |

HTML and SVG follow tag rules, called triggers, from the default
`EmbeddedLanguageRegistry`. Markdown and reStructuredText read the language
from the fence or the directive. Twig parses its own tags and expressions,
and hands the text between them to HTML.

## HTML and SVG tags

As in browsers, an element ends at the first `</script` or `</style`
followed by whitespace, `/`, or `>`, even inside a string or a comment:
`"</script>"` in a script closes the element. SVG skips `<![CDATA[ ... ]]>`
sections while it looks for that closing tag.

### JSON scripts

In HTML, a `<script>` element uses the `json` parser when its `type`
attribute declares a JSON data block:

| `type` value | Content |
| --- | --- |
| `application/json` | JSON data |
| `application/ld+json` | JSON-LD structured data |
| `importmap` | Import map |
| `speculationrules` | Speculation rules |

```php
use Alto\Code\Highlight\CodeParser;

$stream = (new CodeParser())->parse('<script type="application/ld+json">{"a": 1}</script>', 'html');

echo $stream->find(static fn ($token): bool => '"a"' === $token->text)->scope->value;
```

```text
attribute.name
```

The key `"a"` takes the scope of a JSON key. The value must equal one of the
four, compared without case. Other values stay JavaScript: a media type with
parameters, such as `application/json; charset=utf-8`, another JSON media
type, such as `application/manifest+json`, and an unquoted value, such as
`type=importmap`.

The JSON rule comes before the TypeScript rules: `<script
type="application/json" lang="ts">` uses the `json` parser.

### TypeScript scripts

In HTML, a `<script>` element uses the `typescript` parser when one of its
attributes declares TypeScript:

- `type`: `text/typescript`, `application/typescript`, or
  `application/x-typescript`;
- `lang`: `ts` or `typescript`.

```php
use Alto\Code\Highlight\CodeParser;

$stream = (new CodeParser())->parse('<script lang="ts">let a: number;</script>', 'html');

echo $stream->find(static fn ($token): bool => 'number' === $token->text)->scope->value;
```

```text
type.builtin
```

The value must equal one of these, compared without case. Partial matches,
such as `type="text/tsx"`, `lang="tsx"`, or
`type="text/typescript; charset=utf-8"`, stay JavaScript.

Every other `<script>` uses the `javascript` parser: no `type`,
`type="module"`, JavaScript media types, and template types such as
`text/template` or `text/x-handlebars`. In SVG, every `<script>` uses the
`javascript` parser.

## Markdown fences

A fence whose info string is a language identifier highlights its content
with that language. PHP code in a fence may leave out `<?php`:

````php
use Alto\Code\Highlight\CodeParser;

$markdown = <<<'MARKDOWN'
```php
echo 1;
```
MARKDOWN;

$stream = (new CodeParser())->parse($markdown, 'markdown');

echo $stream->find(static fn ($token): bool => 'echo' === $token->text)->scope->value;
````

```text
keyword.control
```

A fence without an identifier, or with an identifier the parser does not
know, keeps its content as one `string` token: the Markdown still
highlights, and the code stays readable. The same holds when an embedded
parser fails.

## Named Twig blocks

By default, Twig hands every text between its tags to HTML. To highlight a
named block with another language, add a Twig plan to the registry: here,
the `javascript` block uses the `javascript` parser.

```php
use Alto\Code\Highlight\CodeParser;
use Alto\Code\Highlight\Embedded\EmbeddedLanguagePlan;
use Alto\Code\Highlight\Embedded\EmbeddedLanguageRegistry;
use Alto\Code\Highlight\Embedded\EmbeddedTrigger;

$source = '{% block javascript %}const ready = true;{% endblock %}';
$startsWithConst = static fn ($token): bool => str_starts_with($token->text, 'const');

$token = (new CodeParser())->parse($source, 'twig')->find($startsWithConst);
printf("%s (%s)\n", $token->text, $token->scope->value);

$plans = EmbeddedLanguageRegistry::getDefaultPlans();
$plans[] = EmbeddedLanguagePlan::forHost('twig', [
    EmbeddedTrigger::block('javascript', 'javascript'),
]);

$parser = new CodeParser(new EmbeddedLanguageRegistry($plans));

$token = $parser->parse($source, 'twig')->find($startsWithConst);
printf("%s (%s)\n", $token->text, $token->scope->value);
```

```text
const ready = true; (markup.text)
const (keyword.declaration)
```

A registry you pass replaces the default one: start from
`getDefaultPlans()` so HTML, SVG, and Markdown keep their rules. A later plan
for the same host replaces the earlier one. `EmbeddedTrigger::block()`
lowercases the block name and the target identifier. Pass the registry to
`Highlighter` the same way, as its second argument.

## Custom tag triggers

A tag trigger can require attributes, to send a tag to another parser. The
first trigger that matches wins, so put a constrained trigger before the
generic trigger of the same tag:

```php
use Alto\Code\Highlight\CodeParser;
use Alto\Code\Highlight\Embedded\EmbeddedLanguagePlan;
use Alto\Code\Highlight\Embedded\EmbeddedLanguageRegistry;
use Alto\Code\Highlight\Embedded\EmbeddedTrigger;

$registry = new EmbeddedLanguageRegistry([
    EmbeddedLanguagePlan::forHost('html', [
        EmbeddedTrigger::tag('style', 'css'),
        EmbeddedTrigger::tag('script', 'html', [
            'type' => ['text/x-template'],
        ]),
        EmbeddedTrigger::tag('script', 'javascript'),
    ]),
]);

$source = '<script type="text/x-template"><p>Hi</p></script>';
$stream = (new CodeParser($registry))->parse($source, 'html');

echo $stream->find(static fn ($token): bool => 'p' === $token->text)->scope->value;
```

```text
tag.name
```

The `<p>` inside the template takes the scope of an HTML tag. This plan
replaces the whole default HTML plan, JSON and TypeScript triggers included:
add them back when those scripts must keep their parsers.

Attribute names and values compare without case. A `null` value, as in
`['async' => null]`, requires only that the attribute be present.

## Turn a pair off

`setEmbeddingEnabled()` turns off one host and target pair on a highlighter
or a parser. The content stays visible, as text of the host:

```php
use Alto\Code\Highlight\CodeParser;

$parser = new CodeParser();
$parser->setEmbeddingEnabled('html', 'javascript', false);

$stream = $parser->parse('<script>const a = 1;</script>', 'html');

echo $stream->find(static fn ($token): bool => 'const a = 1;' === $token->text)->scope->value;
```

```text
markup.text
```

Pass `true` to turn the pair back on. The setting belongs to that instance
and to the lowercased `host:target` pair:

- turning off `html:json` sends JSON scripts to the next matching trigger:
  TypeScript when the element declares it, JavaScript otherwise;
- turning off `html:javascript` leaves TypeScript scripts parsed, through
  `html:typescript`;
- Markdown fences read their language from the source, and stay highlighted
  whatever the setting.
