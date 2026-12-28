# CHANGELOG

## [1.2.0] - YYYY-MM-DD

### Added

- Kotlin, C, C++, TOML and reStructuredText languages.
- Versus, Neo, Edo, Cafein, Dusk and Eboo themes; a light variant for Cardula.
- ANSI terminal output: `Highlighter::highlightAnsi()`.
- Language aliases: `sh` and `zsh` for Bash, `kt` and `kts` for Kotlin, `h` for C, `c++`, `cc`,
  `cxx`, `hpp` and `hxx` for C++, `rest` for HTTP.
- JSON and TypeScript `<script>` blocks are highlighted as such.
- PHP attributes and named arguments are highlighted.

### Changed

- Built-in language classes are `final`.
- Theme colours reach WCAG AA contrast; no token is bold.
- The GitHub theme matches the colours of github.com.
- The Alto theme has a new palette on the ALTO brand surfaces.
- Plain text uses the base text colour.
- PHP open and close tags are `meta`.
- PHP 8.6 is tested.
- `Scope::Namespace` is renamed `Scope::NamespaceName`: PHP 8.6 deprecates enum cases named
  `Namespace`. The scope value stays `namespace`.

### Deprecated

- `DraculaTheme` and `NoctisTheme`: use `CardulaTheme` and `MidnightTheme`.

### Fixed

- Hangs on valid CSS, Dockerfile, dotenv and HTML input.
- Hangs on a trailing `<` or an unrecognised declaration such as `<!foo>` in HTML, XML and SVG.
- Lost or duplicated characters in C#, Dockerfile, HTTP, JavaScript, JSON, Markdown, Ruby, Rust,
  Swift and TypeScript.
- `<script>` and `<style>` end at their closing tag.
- Modern CSS: nesting, at-rules, selectors, custom properties. SCSS uses the CSS rules.
- Scopes in Bash, Java, JavaScript, JSON, Makefile, Markdown, PHP, SQL, Twig, TypeScript and YAML.
- Token positions for every language.

## [1.1.0] - 2026-09-14

- Add `CodeParser` as a theme-independent API for semantic token streams.
- Parse PHP fragments with or without an opening tag while preserving exact source text and token
  positions.

## [1.0.0] - 2026-08-09

- Initial release.

[1.2.0]: https://github.com/altophp/code-highlight/releases/tag/v1.2.0
[1.1.0]: https://github.com/altophp/code-highlight/releases/tag/v1.1.0
[1.0.0]: https://github.com/altophp/code-highlight/releases/tag/v1.0.0
