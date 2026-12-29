# CHANGELOG

## [1.2.0] - 2026-12-29

### Added

- Highlight Kotlin, C, C++, TOML and reStructuredText.
- Render ANSI terminal output with `Highlighter::highlightAnsi()`.
- Add Versus, Neo, Edo, Cafein, Dusk and Eboo themes and a light Cardula variant.
- Recognize `sh` and `zsh` for Bash, `kt` and `kts` for Kotlin, `h` for C,
  `c++`, `cc`, `cxx`, `hpp` and `hxx` for C++, and `rest` for HTTP.
- Highlight JSON and TypeScript inside HTML script elements, and PHP attributes
  and named arguments.

### Changed

- Rename `Scope::Namespace` to `Scope::NamespaceName`. Its string value remains
  `namespace`.
- Make the built-in language classes final.
- Improve theme contrast and remove bold token styling. Update the GitHub
  and Alto palettes and use the base text colour for plain text.
- Classify PHP opening and closing tags as `meta`.
- Remove the PHP upper bound in Composer. The minimum remains PHP 8.4.

### Deprecated

- Replace `DraculaTheme` with `CardulaTheme` and `NoctisTheme` with `MidnightTheme`.

### Fixed

- Prevent infinite loops on a trailing `<` or an unrecognised declaration
  such as `<!foo>` in HTML, XML and SVG.
- Prevent hangs on valid CSS, Dockerfile, dotenv and HTML input.
- Preserve all source characters in C#, Dockerfile, HTTP, JavaScript, JSON,
  Markdown, Ruby, Rust, Swift and TypeScript token streams.
- End embedded scripts and styles at their closing tags.
- Handle nested CSS, at-rules, selectors and custom properties in CSS and SCSS.
- Correct token scopes in Bash, Java, JavaScript, JSON, Makefile, Markdown,
  PHP, SQL, Twig, TypeScript and YAML, and report positions for every language.

## [1.1.0] - 2026-09-14

- Add `CodeParser` as a theme-independent API for semantic token streams.
- Parse PHP fragments with or without an opening tag while preserving exact source text and token
  positions.

## [1.0.0] - 2026-08-09

- Initial release.

[1.2.0]: https://github.com/altophp/code-highlight/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/altophp/code-highlight/releases/tag/v1.1.0
[1.0.0]: https://github.com/altophp/code-highlight/releases/tag/v1.0.0
