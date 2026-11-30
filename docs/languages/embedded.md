# Embedded languages

Some host languages delegate parts of their source to another registered
parser. The outer highlighter still returns one escaped HTML block and uses one
theme.

## Built-in behavior

| Host identifier | Embedded content | Target identifier |
|---|---|---|
| `html` | Content of `<style>` tags | `css` |
| `html` | Content of `<script>` tags declared as JSON data | `json` |
| `html` | Content of `<script>` tags declared as TypeScript | `typescript` |
| `html` | Content of other `<script>` tags | `javascript` |
| `svg` | Content of `<style>` tags | `css` |
| `svg` | Content of `<script>` tags | `javascript` |
| `markdown` | Content of a fenced block whose info string is an identifier | Dynamic |
| `twig` | Template text outside Twig delimiters | `html` |

HTML and SVG use declarative tag triggers from the default
`EmbeddedLanguageRegistry`. Markdown resolves the fenced identifier
dynamically. Twig parses its expressions and tags itself, while delegating
ordinary template text to HTML.

The default Twig plan has no named block mappings. Add them explicitly when a
Twig block contains CSS, JavaScript, or another language.

## HTML and SVG tags

No extra configuration is required:

```php
$source = <<<'HTML'
<style>
    .notice { color: rebeccapurple; }
</style>
<script>
    const notice = document.querySelector('.notice');
</script>
HTML;

$html = $highlighter->highlight($source, 'html');
```

The tag and attributes use the host parser. Text up to the matching closing tag
uses the `css`, `json`, `typescript`, or `javascript` parser.

As in browsers, the element ends at the first `</script` or `</style` followed by
whitespace, `/` or `>`, even inside a string or a comment: `"</script>"` in a
script closes the element. SVG skips `<![CDATA[ ... ]]>` sections while looking
for that closing tag.

### JSON scripts

In HTML, a `<script>` element uses the `json` parser when its `type` attribute
declares a JSON data block:

| `type` value | Content |
|---|---|
| `application/json` | JSON data |
| `application/ld+json` | JSON-LD structured data |
| `importmap` | Import map |
| `speculationrules` | Speculation rules |

```php
$source = <<<'HTML'
<script type="application/ld+json">
    {"@context": "https://schema.org", "@type": "SoftwareSourceCode"}
</script>
HTML;

$html = $highlighter->highlight($source, 'html');
```

The attribute value must equal one of these values, compared
case-insensitively. Media type parameters and other JSON media types do not
count: `type="application/json; charset=utf-8"` and
`type="application/manifest+json"` stay JavaScript. An unquoted value such as
`type=importmap` is not read as an attribute value, so that script stays
JavaScript too.

The JSON trigger comes before the TypeScript triggers: `<script
type="application/json" lang="ts">` uses the `json` parser.

### TypeScript scripts

In HTML, a `<script>` element uses the `typescript` parser when one of its
attributes declares TypeScript:

| Attribute | Accepted values |
|---|---|
| `type` | `text/typescript`, `application/typescript`, `application/x-typescript` |
| `lang` | `ts`, `typescript` |

```php
$source = <<<'HTML'
<script lang="ts">
    interface User { name: string }
</script>
HTML;

$html = $highlighter->highlight($source, 'html');
```

The attribute value must equal one of these values, compared
case-insensitively. Partial matches do not count: `type="text/tsx"`,
`lang="tsx"`, and `type="text/typescript; charset=utf-8"` stay JavaScript.

Other `<script>` elements match neither the JSON nor the TypeScript triggers
and reach the generic `<script>` trigger, which uses the `javascript` parser:
a missing `type`, `type="module"`, JavaScript media types, and template types
such as `text/template` or `text/x-handlebars`. SVG `<script>` elements always
use the `javascript` parser.

## Markdown fences

Use an exact registered identifier in the fence:

````markdown
```php
echo "Embedded PHP";
```
````

Embedded PHP may omit its opening tag. The highlighter adds one for parsing and
removes the synthetic tag from the rendered result.

If the fence has no identifier, its content is rendered as code text. If the
identifier is unknown or an embedded parser fails, the host highlight still
succeeds and keeps that content visible with the generic string scope.

## Named Twig blocks

Create a registry that replaces the empty default Twig plan while preserving
the other defaults:

```php
use Alto\Code\Highlight\Embedded\EmbeddedLanguagePlan;
use Alto\Code\Highlight\Embedded\EmbeddedLanguageRegistry;
use Alto\Code\Highlight\Embedded\EmbeddedTrigger;
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\AltoTheme;

$plans = EmbeddedLanguageRegistry::getDefaultPlans();
$plans[] = EmbeddedLanguagePlan::forHost('twig', [
    EmbeddedTrigger::block('css', 'css'),
    EmbeddedTrigger::block('javascript', 'javascript'),
]);

$registry = new EmbeddedLanguageRegistry($plans);
$highlighter = new Highlighter(new AltoTheme(), $registry);

$html = $highlighter->highlight(
    '{% block javascript %}const ready = true;{% endblock %}',
    'twig',
);
```

Block names and target identifiers are normalized to lowercase.

Passing a custom registry to `Highlighter` does not merge plans automatically.
The example starts with `getDefaultPlans()` so HTML, SVG, and Markdown keep
their built-in behavior. A later plan for the same host replaces the earlier
one.

## Customize tag triggers

Attribute constraints can route a tag to a different parser. Put a constrained
trigger before a generic trigger for the same tag, because the first matching
trigger wins:

```php
$registry = new EmbeddedLanguageRegistry([
    EmbeddedLanguagePlan::forHost('html', [
        EmbeddedTrigger::tag('style', 'css'),
        EmbeddedTrigger::tag('script', 'html', [
            'type' => ['text/x-template'],
        ]),
        EmbeddedTrigger::tag('script', 'javascript'),
    ]),
]);
```

This plan replaces the default HTML plan, including its JSON and TypeScript
triggers. Add them back when those scripts must keep the `json` and
`typescript` parsers.

Constraint names and values are compared case-insensitively. A `null`
constraint requires only that the attribute be present.

## Toggle a host/target pair

Configured tag or block triggers are enabled by default:

```php
$highlighter->setEmbeddingEnabled('html', 'javascript', false);
$plainScript = $highlighter->highlight($source, 'html');

$highlighter->setEmbeddingEnabled('html', 'javascript', true);
$parsedScript = $highlighter->highlight($source, 'html');
```

The toggle is stored per highlighter instance and per normalized
`host:target` pair. Disabling a pair keeps the embedded source visible, but the
host parser treats it as markup text instead of delegating it.

JSON scripts in HTML use the `html:json` pair. Disabling it hands them to the
next matching trigger: the generic `<script>` trigger and its `javascript`
parser, or a TypeScript trigger when the element also declares TypeScript.

TypeScript scripts in HTML use the `html:typescript` pair, so disabling
`html:javascript` leaves them parsed.

Dynamic Markdown fences are not declarative triggers, so
`setEmbeddingEnabled()` does not toggle them.
