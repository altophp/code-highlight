# Compatibility

When upgrading within 1.x, keep your language identifiers, scope values
and CSS selectors. If you ship a copy of a built-in stylesheet, regenerate
it with `getStylesheet()` to pick up palette changes.

## Upgrading from 1.1

- Replace `Scope::Namespace` with `Scope::NamespaceName`. Its string value
  remains `namespace`, so stored scope names still work.
- Built-in languages are now final. For a [custom language](languages.md#custom-languages),
  implement `LanguageInterface` and register the parser with `registerLanguage()`.

## Public API

The 1.x series preserves documented public signatures, language identifiers,
semantic scopes and the extension interfaces for languages and themes.

For HTML, rely on the documented elements, CSS classes and source escaping.
Whitespace between elements can vary. For terminal output, compare the
displayed text and styles. Several sequences of ANSI codes can produce
the same appearance.

Use [CodeParser](parse-code.md) to inspect tokens. Each language can change
how it recognizes them internally.
