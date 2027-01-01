# C++

The `cpp` parser highlights C++20 source code. It shares its lexer and
semantic parser with [C](c.md) and adds the C++ keywords, namespaces,
templates, concepts, modules, raw strings and user-defined literals.

## Identifiers

| Identifier | Parser |
|---|---|
| `cpp` | C++ |
| `c++` | C++ (alias) |
| `cc` | C++ (alias) |
| `cxx` | C++ (alias) |
| `hpp` | C++ (alias) |
| `hxx` | C++ (alias) |

```php
use Alto\Code\Highlight\CodeParser;

$source = 'std::vector<int> scores;';
$tokens = new CodeParser()->parse($source, 'cpp');

foreach ($tokens->withoutWhitespace() as $token) {
    echo $token->text, ' ', $token->scope->value, "\n";
}
```

The `cpp` parser separates the namespace, container type and element type.

```text
std namespace
:: operator
vector support.type
< operator
int type.builtin
> operator
scores variable
; punctuation
```

The `h` alias resolves to C. Pass `cpp` for a C++ header that uses the `.h`
extension; [C header files](c.md#header-files) explains the choice.

## Recognized constructs

Every construct listed for [C](c.md#recognized-constructs) applies, with these
additions:

| Construct | Examples | Scope |
|---|---|---|
| Keywords | `constexpr`, `consteval`, `concept`, `requires`, `co_await`, `noexcept` | `keyword` family |
| Contextual keywords | `override` and `final` after a declarator, `import` and `module` | `storage.modifier`, `keyword.declaration` |
| Namespaces | `namespace app::detail`, `std::`, `namespace fs = std::filesystem;` | `namespace` |
| Classes | `class Shape : public Base`, constructors, destructors | `type.definition`, `function.definition` |
| Member initializers | `: name_(name), Base{1}` | `variable.property`, `type.reference` |
| Out-of-line members | `void Shape::draw() const`, `Ring<T, N>::push(...)` | `function.definition` |
| Templates | `template <typename T, class... Ts>`, `std::vector<Item>` | `type.definition`, `type.reference` |
| Concepts | `concept Number = ...;`, `template <Number T>` | `type.definition` |
| Aliases | `using Id = int;` | `type.definition` |
| Scoped enumerations | `enum class Mode : char { On }`, `Mode::On` | `enum.case` |
| Standard library | `std::string`, `std::unique_ptr`, `std::printf` | `support.type`, `function.builtin` |
| Trailing return types | `auto f() -> Result` | `type.reference` |
| `this` | `this->value` | `variable.this` |
| Attributes | `[[nodiscard("reason")]]`, `[[gnu::always_inline]]`, `[[likely]]` | `attribute.name` |
| Raw strings | `R"(text)"`, `R"sql(SELECT ")")sql"`, `u8R"x(...)x"` | `string` |
| User-defined literals | `"text"s`, `"view"sv`, `12_km`, `10ms` | `string`, `number` |
| Digit separators | `1'000'000`, `0xFFFF'FFFF` | `number` |
| Modules | `export module app.shapes;`, `import <vector>;` | `keyword.declaration`, `namespace`, `string` |

## How the parser reads declarations

- `<` and `>` count as template brackets when the argument list is balanced
  and followed by a call, a qualifier, a declarator or a closing token.
  Comparisons that match this shape are highlighted as template arguments.
- The highlighter can color `Widget item(1, 2);` as a function declaration.
  In C++ this statement initializes an object.
- Class names are types throughout the source, whatever namespace declares
  them.
- Standard library names are recognized after `std::` only.
- `operator` overloads keep the `keyword` and `operator` scopes rather than a
  function definition scope.
