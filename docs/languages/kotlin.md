# Kotlin

The Kotlin parser reads `.kt` source files and `.kts` scripts, and tells
declarations, calls, types, and string templates apart.

```php
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Theme\AltoTheme;

$highlighter = new Highlighter(new AltoTheme());

echo $highlighter->highlight('fun main() = println("Hi")', 'kotlin');
```

```html
<pre class="alto-highlight language-kotlin"><code class="language-kotlin"><span class="alto-keyword">fun</span> <span class="alto-function">main</span><span class="alto-punctuation">(</span><span class="alto-punctuation">)</span> <span class="alto-operator">=</span> <span class="alto-function">println</span><span class="alto-punctuation">(</span><span class="alto-string">&quot;Hi&quot;</span><span class="alto-punctuation">)</span></code></pre>
```

## Identifiers

- `kotlin`: the language identifier.
- `kt`, `kts`: aliases, named after the file extensions.

Every identifier renders the `language-kotlin` class. The sample file is
`examples/languages/kotlin.kt`.

## Scopes

The parser works in two passes: a lexer splits the source into tokens, then
a semantic pass gives each token its scope from the code around it. Here,
the scopes of a data class and a function, without whitespace and
punctuation:

```php
use Alto\Code\Highlight\CodeParser;
use Alto\Code\Highlight\Scope;

$source = <<<'KOTLIN'
data class User(val name: String, val active: Boolean = true)

fun greet(users: List<User>) =
    users.filter { it.active }.map { "Hello, ${it.name}!" }
KOTLIN;

foreach ((new CodeParser())->parse($source, 'kotlin')->withoutWhitespace() as $token) {
    if (Scope::Punctuation !== $token->scope) {
        printf("%-9s %s\n", $token->text, $token->scope->value);
    }
}
```

```text
data      storage.modifier
class     keyword.declaration
User      type.definition
val       keyword.declaration
name      variable.property
String    type.builtin
val       keyword.declaration
active    variable.property
Boolean   type.builtin
=         operator
true      boolean
fun       keyword.declaration
greet     function.definition
users     variable.parameter
List      type.reference
<         operator
User      type.reference
>         operator
=         operator
users     variable
filter    function.call
it        variable.parameter
active    variable.property
map       function.call
"Hello,   string
${        string.template.expression
it        variable.parameter
name      variable.property
}         string.template.expression
!"        string
```

| Construct | Example | Scope |
| --- | --- | --- |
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

### Soft keywords

Soft and modifier keywords keep their keyword scope only where Kotlin reads
them as keywords. In `val data = 1` or `fun get(index: Int)`, `data` and
`get` are names.

### Strings and literals

- Templates split the string into literal fragments, the `$`, `${`, and `}`
  delimiters, and the embedded expression. Expressions highlight as code,
  nested strings and lambdas included: `"${items.map { "<$it>" }}"`.
- Raw strings (`"""..."""`) keep backslashes as text and still expand
  templates. Extra quotes before the closing delimiter belong to the content.
- Character literals take escapes such as `'\n'` and `'\''`.
- Numbers take underscores, hexadecimal and binary prefixes, exponents, and
  the `L`, `u`, `uL`, `f`, and `F` suffixes. Ranges such as `1..10` stay
  whole.
- Block comments nest, as in Kotlin. A script may start with a shebang line.

## How the parser reads calls

The parser uses nearby tokens to classify a name.

- A capitalized call such as `User("Ada")` is a `function.call`: constructors
  and functions share the same syntax.
- An infix call is recognized between two operands on one line, such as
  `1 until 10`. A name followed by no operand stays a variable.
- A class body is recognized when `{` follows the class header on the same
  line, or follows a supertype list.
- Inside `@[A B]` multi-annotations, the annotation names take the scopes of
  types and calls.
