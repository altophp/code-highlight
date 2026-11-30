<?php

declare(strict_types=1);

/*
 * This file is part of the ALTO library.
 *
 * © 2026-present Simon André
 *
 * For full copyright and license information, please see
 * the LICENSE file distributed with this source code.
 */

namespace Alto\Code\Highlight\Ansi;

use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\ThemeInterface;

/**
 * Terminal styles for semantic scopes.
 *
 * Build one from an existing theme with fromTheme(), which reads the colors and
 * text attributes the theme stylesheet applies to each scope's CSS classes, or
 * pass the styles explicitly.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class AnsiTheme
{
    /**
     * @var array<string, AnsiStyle>
     */
    private array $styles;

    /**
     * @param array<string, AnsiStyle> $styles Styles keyed by Scope value; missing scopes use the terminal default
     */
    public function __construct(array $styles = [])
    {
        $this->styles = array_filter($styles, static fn(AnsiStyle $style): bool => !$style->isPlain());
    }

    /**
     * Derive terminal styles from a theme's CSS classes and stylesheet.
     *
     * Each scope receives the `color`, `font-weight`, `font-style`, and
     * `text-decoration` declarations of the stylesheet rules that target its
     * CSS classes. Hexadecimal and `rgb()` colors are supported; other color
     * notations and background colors are ignored.
     *
     * A rule scoped to a language, such as `.language-json .attribute`, applies
     * only when $language names that language, as the `language-*` class of the
     * HTML output does.
     */
    public static function fromTheme(ThemeInterface $theme, ?string $language = null): self
    {
        $languageClass = self::languageClass($language);
        $rules = self::parseRules($theme->getStylesheet(), $languageClass);
        $styles = [];

        foreach ($theme->getCssClasses() as $scope => $cssClass) {
            $tokenClasses = preg_split('/\s+/', trim($cssClass), -1, PREG_SPLIT_NO_EMPTY);
            if (false === $tokenClasses || [] === $tokenClasses) {
                continue;
            }
            if (null !== $languageClass) {
                $tokenClasses[] = $languageClass;
            }

            $declarations = self::cascade($rules, $tokenClasses);
            if ([] !== $declarations) {
                $styles[$scope] = self::createStyle($declarations);
            }
        }

        return new self($styles);
    }

    /**
     * Return the style of a scope, or null when it keeps the terminal default.
     */
    public function getStyle(Scope $scope): ?AnsiStyle
    {
        return $this->styles[$scope->value] ?? null;
    }

    /**
     * @return array<string, AnsiStyle> Styles keyed by Scope value
     */
    public function getStyles(): array
    {
        return $this->styles;
    }

    /**
     * Extract the class-only compound selectors and their declarations.
     *
     * Only the last compound selector of each selector is kept, so
     * `.alto-highlight .token.comment` targets elements with both the `token`
     * and `comment` classes. Selectors with pseudo-classes, attributes, or
     * element names are ignored. A selector with a `language-*` ancestor class
     * is kept only for that language, and counts that class in its weight.
     *
     * @return list<array{classes: list<string>, declarations: array<string, string>}>
     */
    private static function parseRules(string $css, ?string $languageClass): array
    {
        $css = (string) preg_replace('~/\*.*?\*/~s', '', $css);
        preg_match_all('/([^{};]+)\{([^{}]*)\}/', $css, $matches, PREG_SET_ORDER);

        $rules = [];
        foreach ($matches as [, $selectorList, $body]) {
            $declarations = self::parseDeclarations($body);
            if ([] === $declarations) {
                continue;
            }

            foreach (explode(',', $selectorList) as $selector) {
                $compounds = preg_split('/[\s>+~]+/', trim($selector), -1, PREG_SPLIT_NO_EMPTY);
                $compound = false === $compounds || [] === $compounds ? '' : $compounds[array_key_last($compounds)];

                if (1 !== preg_match('/^(?:\.[A-Za-z0-9_-]+)+$/', $compound)) {
                    continue;
                }

                $classes = explode('.', substr($compound, 1));
                $ancestors = implode(' ', array_slice($compounds, 0, -1));
                if (preg_match_all('/\.(language-[A-Za-z0-9_-]+)/', $ancestors, $languageMatches) > 0) {
                    if (!in_array($languageClass, $languageMatches[1], true)) {
                        continue;
                    }
                    // The language class weighs like a class of the token itself.
                    $classes[] = $languageClass;
                }

                $rules[] = [
                    'classes' => $classes,
                    'declarations' => $declarations,
                ];
            }
        }

        return $rules;
    }

    /**
     * The `language-*` class that the HTML output gives a language identifier.
     */
    private static function languageClass(?string $language): ?string
    {
        if (null === $language) {
            return null;
        }

        $language = trim((string) preg_replace('/[^a-z0-9\-]+/', '-', strtolower(trim($language))), '-');

        return '' === $language ? null : 'language-' . $language;
    }

    /**
     * @return array<string, string>
     */
    private static function parseDeclarations(string $body): array
    {
        $declarations = [];

        foreach (explode(';', $body) as $declaration) {
            $parts = explode(':', $declaration, 2);
            if (2 !== count($parts)) {
                continue;
            }

            $property = strtolower(trim($parts[0]));
            if (!in_array($property, ['color', 'font-weight', 'font-style', 'text-decoration', 'text-decoration-line'], true)) {
                continue;
            }

            $value = trim((string) preg_replace('/!\s*important\s*$/i', '', $parts[1]));
            $declarations[$property] = strtolower($value);
        }

        return $declarations;
    }

    /**
     * Merge the declarations of matching rules: more classes win, then later rules.
     *
     * @param list<array{classes: list<string>, declarations: array<string, string>}> $rules
     * @param list<string>                                                             $tokenClasses
     *
     * @return array<string, string>
     */
    private static function cascade(array $rules, array $tokenClasses): array
    {
        $matching = [];
        foreach ($rules as $order => $rule) {
            if ([] === array_diff($rule['classes'], $tokenClasses)) {
                $matching[] = [count($rule['classes']), $order, $rule['declarations']];
            }
        }

        usort($matching, static fn(array $a, array $b): int => [$a[0], $a[1]] <=> [$b[0], $b[1]]);

        $declarations = [];
        foreach ($matching as [, , $ruleDeclarations]) {
            $declarations = array_replace($declarations, $ruleDeclarations);
        }

        return $declarations;
    }

    /**
     * @param array<string, string> $declarations
     */
    private static function createStyle(array $declarations): AnsiStyle
    {
        $weight = $declarations['font-weight'] ?? 'normal';
        $decoration = ($declarations['text-decoration'] ?? '') . ' ' . ($declarations['text-decoration-line'] ?? '');

        return new AnsiStyle(
            color: self::parseColor($declarations['color'] ?? ''),
            bold: in_array($weight, ['bold', 'bolder'], true) || (is_numeric($weight) && (int) $weight >= 600),
            italic: in_array($declarations['font-style'] ?? 'normal', ['italic', 'oblique'], true),
            underline: str_contains($decoration, 'underline'),
        );
    }

    private static function parseColor(string $value): ?string
    {
        // The alpha channel of #rgba and #rrggbbaa is dropped: terminals cannot blend.
        if (1 === preg_match('/^#(?:[0-9a-f]{3,4}|[0-9a-f]{6}|[0-9a-f]{8})$/', $value)) {
            return '#' . substr($value, 1, strlen($value) <= 5 ? 3 : 6);
        }

        if (1 === preg_match('/^rgba?\(\s*(\d{1,3})\s*,?\s*(\d{1,3})\s*,?\s*(\d{1,3})\s*(?:[,\/]\s*[\d.]+%?\s*)?\)$/', $value, $matches)) {
            return sprintf('#%02x%02x%02x', min(255, (int) $matches[1]), min(255, (int) $matches[2]), min(255, (int) $matches[3]));
        }

        return null;
    }
}
