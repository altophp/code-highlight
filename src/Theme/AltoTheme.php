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

namespace Alto\Code\Highlight\Theme;

use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\ThemeInterface;

/**
 * Alto Theme - the ALTO palette, with Dark and Light modes.
 *
 * Surfaces are the ALTO brand constants (Plane and Paper). Token colours are
 * OKLCH hues kept constant across modes, with the lightness set for WCAG AA.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class AltoTheme implements ThemeInterface
{
    public function __construct(
        private readonly bool $dark = true,
    ) {}

    public function getName(): string
    {
        return $this->dark ? 'Alto Dark' : 'Alto Light';
    }

    public function isDark(): bool
    {
        return $this->dark;
    }

    public function getCssClasses(): array
    {
        return $this->prefixed([
            // Comments
            [Scope::Comment, 'comment'],
            [Scope::CommentDocblock, 'comment'],
            [Scope::CommentTask, 'comment'],

            // Keywords & modifiers
            [Scope::Keyword, 'keyword'],
            [Scope::KeywordDeclaration, 'keyword'],
            [Scope::KeywordOperator, 'keyword'],
            [Scope::KeywordControl, 'keyword'],
            [Scope::StorageModifier, 'keyword'],
            [Scope::Operator, 'operator'],
            [Scope::Punctuation, 'punctuation'],

            // Literals
            [Scope::String, 'string'],
            [Scope::StringInterpolated, 'string'],
            [Scope::StringTemplateExpression, 'string'],
            [Scope::Number, 'number'],
            [Scope::Boolean, 'number'],
            [Scope::Null, 'number'],
            [Scope::RegExp, 'number'],
            [Scope::Constant, 'constant'],
            [Scope::BuiltInConstant, 'constant'],
            [Scope::EnumCase, 'constant'],

            // Variables
            [Scope::Variable, 'variable'],
            [Scope::VariableParameter, 'variable'],
            [Scope::VariableProperty, 'variable'],
            [Scope::VariableThis, 'variable-special'],

            // Namespaces & types
            [Scope::NamespaceName, 'type'],
            [Scope::TypeDefinition, 'type'],
            [Scope::TypeReference, 'type'],
            [Scope::BuiltInType, 'type'],

            // Functions
            [Scope::FunctionDefinition, 'function'],
            [Scope::FunctionCall, 'function'],
            [Scope::FunctionBuiltin, 'function'],

            // Attributes & markup
            [Scope::AttributeName, 'variable'],
            [Scope::AttributeValue, 'string'],
            [Scope::TagName, 'keyword'],
            [Scope::TagAttributeName, 'variable'],
            [Scope::TagAttributeValue, 'string'],
            [Scope::MarkupText, ''],
            [Scope::SectionName, 'type'],

            // Diff / meta / diagnostics
            [Scope::DiffAdded, 'string'],
            [Scope::DiffRemoved, 'constant'],
            [Scope::DiffChanged, 'number'],
            [Scope::Meta, 'constant'],
            [Scope::DiagnosticError, 'constant'],
            [Scope::DiagnosticWarning, 'constant'],
            [Scope::DiagnosticInfo, 'constant'],

            // Support buckets
            [Scope::SupportType, 'type'],
            [Scope::SupportFunction, 'function'],
            [Scope::SupportConstant, 'constant'],

            // Misc
            [Scope::Whitespace, 'punctuation'],
        ]);
    }

    /**
     * @param array<array{Scope, string}> $map
     *
     * @return array<string, string>
     */
    private function prefixed(array $map): array
    {
        $classes = [];
        foreach ($map as [$scope, $suffix]) {
            $classes[$scope->value] = '' === $suffix ? '' : 'alto-' . $suffix;
        }

        return $classes;
    }

    public function getStylesheet(): string
    {
        // Brand surfaces (Ink, Plane, Paper) and OKLCH hues. Each colour keeps its hue and chroma
        // in both modes; its lightness is set so that it reads at 4.5:1 or more on the background.
        if ($this->dark) {
            $bg = '#0b0b0b'; // Plane
            $fg = '#f7f5f0'; // Paper
            $comment = '#768997'; // Slate blue, H 240
            $keyword = '#96c0fe'; // Blue, H 258
            $function = '#e7d7a7'; // Pale gold, H 92
            $type = '#bab3ff'; // Violet, H 288
            $variable = '#e2afac'; // Dusty rose, H 22
            $string = '#a3cc8a'; // Pale green, H 134
            $number = '#fe9daf'; // Rose, H 8
            $constant = '#d5adde'; // Mauve, H 320
            $operator = '#a2c0eb'; // Muted blue, H 258
            $punctuation = '#a4a4a4'; // Neutral gray
        } else {
            $bg = '#f7f5f0'; // Paper
            $fg = '#0b0b0b'; // Plane
            $comment = '#5f717e'; // Slate blue, H 240
            $keyword = '#3a69ad'; // Blue, H 258
            $function = '#7e643c'; // Amber brown, H 78
            $type = '#665da4'; // Violet, H 288
            $variable = '#885b59'; // Dusty rose, H 22
            $string = '#507537'; // Pale green, H 134
            $number = '#a1475c'; // Rose, H 8
            $constant = '#7d5986'; // Mauve, H 320
            $operator = '#4f6a91'; // Muted blue, H 258
            $punctuation = '#696969'; // Neutral gray
        }

        return <<<CSS
/* Alto Theme ({$this->getName()}) */
.alto-highlight {
    background-color: {$bg};
    color: {$fg};
    padding: 1em;
    border-radius: 6px;
    overflow-x: auto;
    font-family: 'JetBrains Mono', 'Fira Code', Consolas, monospace;
    font-weight: 200; /* Base weight: Extra Light */
    line-height: 1.5;
}

.alto-comment { color: {$comment}; font-weight: 100; font-style: italic; } /* Thin */
.alto-keyword { color: {$keyword}; font-weight: 300; } /* Light (Bold-ish relative to 200) */
.alto-function { color: {$function}; }
.alto-type { color: {$type}; font-weight: 300; }
.alto-variable { color: {$variable}; }
.alto-variable-special { color: {$variable}; font-style: italic; }
.alto-string { color: {$string}; }
.alto-number { color: {$number}; }
.alto-constant { color: {$constant}; font-weight: 300; }
.alto-operator { color: {$operator}; }
.alto-punctuation { color: {$punctuation}; font-weight: 200; }
CSS;
    }
}
