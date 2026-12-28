# Compatibility

ALTO Code Highlight follows semantic versioning for its documented entry
points and extension contracts. Patch and minor releases preserve their
signatures and behavior throughout the 1.x series.

## Upgrading from 1.1

Built-in language classes are now final. To customize a language, implement
`LanguageInterface` and register it as a [custom language](languages.md#custom-languages).

Replace `Scope::Namespace` with `Scope::NamespaceName` in PHP code. The
backing value is still `namespace`, so stored scope strings stay valid.

## Exceptions

`LanguageNotFoundException` reports an unknown language identifier.
`ParseException` reports a failure of the PHP or JavaScript parser. Both
live in `Alto\Code\Highlight\Exception`, extend `Exception`, and are part of
the supported exception contract.

The package has no common exception interface: catch the two classes, or
`Exception`, when the same recovery applies to both. Keep the original
source visible when highlighting is optional.

## Supported boundary

The compatibility promise covers:

- generated element structure and documented CSS classes;
- source escaping;
- registered language identifiers;
- semantic `Scope` values;
- documented public signatures;
- the language and theme extension contracts.

Built-in theme colors may change in a minor release. Their CSS class names do
not.

The following details are implementation details:

- concrete lexer, parser, state, and token classes inside a built-in language;
- exact whitespace inside generated HTML;
- the grouping and order of escape sequences inside ANSI output;
- private methods and undocumented types;
- `@internal` base classes of built-in languages and their protected methods. Every
  built-in language class is `final`: a custom language implements `LanguageInterface`;
- test fixtures, documentation tooling, and generated showcase assets.

Those details may change in a minor or patch release when documented behavior
stays compatible. Review the [Languages](languages.md) and
[Themes](themes.md) pages for the public extension contracts.
