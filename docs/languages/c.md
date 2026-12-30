# C

The `c` parser highlights C17 source code and its preprocessor directives. It
also recognizes the C23 spellings that C17 code already reaches through
standard headers: `bool`, `true`, `false`, `alignas`, `alignof`,
`static_assert` and `thread_local`, plus `constexpr`, `nullptr` and `typeof`.

## Identifiers

| Identifier | Parser |
|---|---|
| `c` | C |
| `h` | C (alias) |

```php
use Alto\Code\Highlight\CodeParser;

$source = 'int square(int x);';
$tokens = new CodeParser()->parse($source, 'h');

foreach ($tokens->withoutWhitespace() as $token) {
    echo $token->text, ' ', $token->scope->value, "\n";
}
```

The `h` alias selects the C parser for a header declaration.

```text
int type.builtin
square function.definition
( punctuation
int type.builtin
x variable.parameter
) punctuation
; punctuation
```

## Header files

Use `c` or `h` for C headers. The C parser treats `new` and `class` as
ordinary names. For a C++ header, pass `cpp` even if the file ends in `.h`.

## Recognized constructs

| Construct | Examples | Scope |
|---|---|---|
| Directives | `#include`, `#define`, `#ifdef`, `#elif`, `#pragma` | `keyword` |
| Header names | `<stdio.h>`, `__has_include(<unistd.h>)` | `string` |
| Macro names | `#define BUFFER_SIZE 256`, `#ifndef CONFIG_H` | `constant` |
| Function-like macros | `#define MIN(a, b)` | `function.definition`, `variable.parameter` |
| Directive messages | `#error "unsupported"` | `string` |
| Line continuations | a trailing `\` inside a directive | `punctuation` |
| Type keywords | `int`, `unsigned`, `_Bool`, `_Complex` | `type.builtin` |
| Standard typedefs | `size_t`, `uint8_t`, `FILE`, `va_list` | `support.type` |
| Typedef names | `typedef struct node node_t;` | `type.definition`, `type.reference` |
| Records and enums | `struct point`, `union value`, `enum color` | `type.definition`, `type.reference` |
| Enumerators | `RED` in `enum color { RED };` and later uses | `enum.case` |
| Functions | definitions and prototypes, calls | `function.definition`, `function.call` |
| Library calls | `printf`, `malloc`, `memcpy` | `function.builtin` |
| Parameters and fields | `int count` in a parameter list, struct members | `variable.parameter`, `variable.property` |
| Strings and characters | `"tab\t"`, `L"wide"`, `u8"text"`, `u'c'`, `U'c'` | `string` |
| Numbers | `0x1Fu`, `0b1010`, `0755`, `1.5e-3f`, `0x1.8p3`, `1'000` | `number` |
| Constants | `NULL`, `true`, `EOF`, `__func__`, `MAX_SIZE` | `null`, `boolean`, `support.constant`, `constant.builtin`, `constant` |
| Attributes | `[[nodiscard]]`, `__attribute__((packed))`, `__declspec(dllexport)` | `attribute.name` |
| Comments | `/* block */`, `// line`, `/** Doxygen */`, `/// Doxygen` | `comment`, `comment.docblock` |

Macro parameters keep the `variable.parameter` scope inside the macro body.
An identifier written only in capitals, such as `MAX_SIZE`, is a `constant`
unless it is called like a function.

## How the parser reads declarations

- Macros are not expanded. A macro used where a type or a declaration
  specifier is expected relies on the same heuristics as an unknown name.
- `a * b;` at the start of a statement is a declaration of the pointer `b`,
  which is how a compiler reads it when `a` is a type.
- Typedef names are types throughout the source, whatever block declares them.
- Code in inactive `#if` branches is highlighted. Branches with unbalanced
  braces can affect function detection after them.
- Trigraphs, digraphs and K&R parameter declarations are not recognized.
