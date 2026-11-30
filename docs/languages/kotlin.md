# Kotlin

The Kotlin parser highlights `.kt` source files and `.kts` scripts. Select it
with the `kotlin` identifier or with one of its aliases, `kt` and `kts`:

```php
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\AltoTheme;

$source = <<<'KOTLIN'
data class User(val name: String, val active: Boolean = true)

fun greet(users: List<User>) =
    users.filter { it.active }.map { "Hello, ${it.name}!" }
KOTLIN;

$highlighter = new Highlighter(new AltoTheme());
$html = $highlighter->highlight($source, 'kt');
```

Every alias renders the `language-kotlin` CSS class. Markdown fences need the
exact `kotlin` identifier.

## Recognized constructs

The parser works in two passes. A lexer splits the source into tokens, then a
semantic pass assigns scopes from the surrounding context.

| Construct | Example | Scope |
|---|---|---|
| Declaration keywords | `class`, `fun`, `val`, `var`, `object`, `typealias` | `keyword.declaration` |
| Control flow keywords | `if`, `when`, `for`, `return`, `try`, `catch` | `keyword.control` |
| Type operators | `is`, `!is`, `as`, `as?`, `in`, `!in`, `by` | `keyword.operator` |
| Modifiers | `data`, `sealed`, `private`, `suspend`, `inline`, `vararg` | `storage.modifier` |
| Type declarations | `User` in `data class User` | `type.definition` |
| Type references | `List<String>`, `x: Foo`, `obj as Bar` | `type.reference` |
| Built-in types | `Int`, `String`, `Unit`, `Any`, `IntArray` | `type.builtin` |
| Function declarations | `greet` in `fun greet()`, `fun String.shout()` | `function.definition` |
| Calls | `trim()`, `forEach { }`, `listOf<Int>()`, `a to b` | `function.call` |
| Standard library calls | `println`, `listOf`, `require`, `lazy` | `function.builtin` |
| Parameters | `name: String`, named arguments, `{ a, b -> }`, `it` | `variable.parameter` |
| Properties | `val` in a class body or primary constructor, `user.name` | `variable.property` |
| Receivers | `this`, `super` | `variable.this` |
| Labels | `loop@`, `break@loop`, `this@Outer` | `keyword` for the label part |
| Constants and enum entries | `MAX_SIZE`, `Color.RED`, `enum class E { ONE, TWO }` | `constant`, `enum.case` |
| Annotations | `@Serializable`, `@get:JvmName`, `@file:JvmName` | `attribute.name` |
| Package paths | `com.example` in `package` and `import` | `namespace` |
| String templates | `$name`, `${user.name}` | `string.template.expression` |
| KDoc | `/** ... */` | `comment.docblock` |

Soft and modifier keywords keep their keyword scope only where Kotlin treats
them as keywords. In `val data = 1` or `fun get(index: Int)`, `data` and `get`
are names.

## Strings and literals

- Templates split the string into literal fragments, the `$`, `${`, and `}`
  delimiters, and the embedded expression. Expressions are highlighted as code,
  including nested strings and lambdas: `"${items.map { "<$it>" }}"`.
- Raw strings (`"""..."""`) keep backslashes as text and still expand
  templates. Extra quotes before the closing delimiter belong to the content.
- Character literals support escapes such as `'\n'`, `'\''`, and `'A'`.
- Numbers support underscores, hexadecimal and binary prefixes, exponents, and
  the `L`, `u`, `uL`, `f`, and `F` suffixes. Ranges such as `1..10` stay intact.
- Block comments nest, as in Kotlin. A script may start with a shebang line.

## Limitations

The parser uses local context and does not resolve symbols:

- A capitalized call such as `User("Ada")` is a `function.call`, because
  constructors and functions share the same syntax.
- Infix calls are recognized between two operands on one line, such as
  `1 until 10`. A name that is not followed by an operand stays a variable.
- Class bodies are recognized when `{` follows the class header on the same
  line or after a supertype list.
- Inside `@[A B]` multi-annotations, the annotation names use the regular type
  and call scopes.
