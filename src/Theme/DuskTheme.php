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

/*
 * This theme's color palette is inspired by the Ayu theme.
 * Original color scheme © Konstantin Pschera - MIT License
 * https://github.com/ayu-theme/ayu-colors
 */

namespace Alto\Code\Highlight\Theme;

use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\ThemeInterface;

/**
 * Dusk - color palette inspired by the Ayu theme.
 *
 * Three variants: Dusk Dark (`new DuskTheme()`), Dusk Mirage (`new DuskTheme(mirage: true)`)
 * and Dusk Light (`new DuskTheme(dark: false)`), drawn on Ayu dark, mirage and light.
 *
 * Original Ayu color scheme © Konstantin Pschera - MIT License
 *
 * @see https://github.com/ayu-theme/ayu-colors
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class DuskTheme implements ThemeInterface
{
    /**
     * @param bool $dark   false selects Dusk Light
     * @param bool $mirage true selects Dusk Mirage, the softer dark variant
     *
     * @throws \InvalidArgumentException when $mirage is combined with a light theme
     */
    public function __construct(
        private readonly bool $dark = true,
        private readonly bool $mirage = false,
    ) {
        if ($mirage && !$dark) {
            throw new \InvalidArgumentException('Dusk Mirage is a dark variant: "mirage: true" cannot be combined with "dark: false".');
        }
    }

    public function getName(): string
    {
        return match (true) {
            $this->mirage => 'Dusk Mirage',
            $this->dark => 'Dusk Dark',
            default => 'Dusk Light',
        };
    }

    public function isDark(): bool
    {
        return $this->dark;
    }

    public function getCssClasses(): array
    {
        $prefix = match (true) {
            $this->mirage => 'dusk-mirage-',
            $this->dark => 'dusk-dark-',
            default => 'dusk-light-',
        };

        $classes = [];
        foreach ($this->scopeMap() as [$scope, $suffix]) {
            $classes[$scope->value] = '' === $suffix ? '' : $prefix . $suffix;
        }

        return $classes;
    }

    /**
     * @return array<array{Scope, string}>
     */
    private function scopeMap(): array
    {
        return [
            [Scope::Comment, 'comment'],
            [Scope::CommentDocblock, 'comment-doc'],
            [Scope::CommentTask, 'comment'],
            [Scope::Keyword, 'keyword'],
            [Scope::KeywordDeclaration, 'keyword-declaration'],
            [Scope::KeywordOperator, 'keyword-operator'],
            [Scope::KeywordControl, 'keyword-control'],
            [Scope::StorageModifier, 'keyword'],
            [Scope::Operator, 'operator'],
            [Scope::Punctuation, 'punctuation'],
            [Scope::String, 'string'],
            [Scope::StringInterpolated, 'string-interpolated'],
            [Scope::StringTemplateExpression, 'string'],
            [Scope::Number, 'number'],
            [Scope::Boolean, 'boolean'],
            [Scope::Null, 'null'],
            [Scope::RegExp, 'regexp'],
            [Scope::Constant, 'constant'],
            [Scope::BuiltInConstant, 'constant-magic'],
            [Scope::EnumCase, 'enum-case'],
            [Scope::Variable, 'variable'],
            [Scope::VariableParameter, 'variable-parameter'],
            [Scope::VariableProperty, 'variable-property'],
            [Scope::VariableThis, 'variable-this'],
            [Scope::NamespaceName, 'class-definition'],
            [Scope::TypeDefinition, 'class-definition'],
            [Scope::TypeReference, 'class-name'],
            [Scope::BuiltInType, 'typehint'],
            [Scope::FunctionDefinition, 'function-definition'],
            [Scope::FunctionCall, 'function-call'],
            [Scope::FunctionBuiltin, 'function-call'],
            [Scope::AttributeName, 'attribute'],
            [Scope::AttributeValue, 'string'],
            [Scope::TagName, 'tag'],
            [Scope::TagAttributeName, 'tag-attribute'],
            [Scope::TagAttributeValue, 'string'],
            [Scope::MarkupText, ''],
            [Scope::SectionName, 'type'],
            [Scope::DiffAdded, 'string'],
            [Scope::DiffRemoved, 'constant'],
            [Scope::DiffChanged, 'number'],
            [Scope::Meta, 'constant-class'],
            [Scope::DiagnosticError, 'constant'],
            [Scope::DiagnosticWarning, 'constant'],
            [Scope::DiagnosticInfo, 'constant'],
            [Scope::SupportType, 'class-name'],
            [Scope::SupportFunction, 'function-call'],
            [Scope::SupportConstant, 'constant'],
            [Scope::Whitespace, 'punctuation'],
        ];
    }

    public function getStylesheet(): string
    {
        return match (true) {
            $this->mirage => $this->mirageStylesheet(),
            $this->dark => $this->darkStylesheet(),
            default => $this->lightStylesheet(),
        };
    }

    private function darkStylesheet(): string
    {
        return <<<'CSS'
/* Dusk Dark Theme */
.alto-highlight {
    background-color: #10141c;
    color: #bfbdb6;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.dusk-dark-comment,
.dusk-dark-comment-doc {
    color: #717f8f;
    font-style: italic;
}

.dusk-dark-punctuation,
.dusk-dark-variable,
.dusk-dark-variable-parameter {
    color: #bfbdb6;
}

.dusk-dark-keyword,
.dusk-dark-keyword-declaration,
.dusk-dark-keyword-control {
    color: #ff8f40;
    font-weight: 500;
}

.dusk-dark-keyword-operator,
.dusk-dark-operator {
    color: #f29668;
}

.dusk-dark-string,
.dusk-dark-string-interpolated {
    color: #aad94c;
}

.dusk-dark-regexp {
    color: #95e6cb;
}

.dusk-dark-number,
.dusk-dark-boolean,
.dusk-dark-null,
.dusk-dark-constant,
.dusk-dark-constant-magic,
.dusk-dark-enum-case {
    color: #d2a6ff;
}

.dusk-dark-variable-property {
    color: #f07178;
}

.dusk-dark-variable-this,
.dusk-dark-attribute,
.dusk-dark-constant-class {
    color: #e6c08a;
}

.dusk-dark-function-definition {
    color: #ffb454;
    font-weight: 500;
}

.dusk-dark-function-call,
.dusk-dark-tag-attribute {
    color: #ffb454;
}

.dusk-dark-class-definition {
    color: #59c2ff;
    font-weight: 500;
}

.dusk-dark-class-name,
.dusk-dark-type {
    color: #59c2ff;
}

.dusk-dark-typehint,
.dusk-dark-tag {
    color: #39bae6;
}
CSS;
    }

    private function mirageStylesheet(): string
    {
        return <<<'CSS'
/* Dusk Mirage Theme */
.alto-highlight {
    background-color: #242936;
    color: #cccac2;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.dusk-mirage-comment,
.dusk-mirage-comment-doc {
    color: #8591a1;
    font-style: italic;
}

.dusk-mirage-punctuation,
.dusk-mirage-variable,
.dusk-mirage-variable-parameter {
    color: #cccac2;
}

.dusk-mirage-keyword,
.dusk-mirage-keyword-declaration,
.dusk-mirage-keyword-control {
    color: #ffa659;
    font-weight: 500;
}

.dusk-mirage-keyword-operator,
.dusk-mirage-operator {
    color: #f29e74;
}

.dusk-mirage-string,
.dusk-mirage-string-interpolated {
    color: #d5ff80;
}

.dusk-mirage-regexp {
    color: #95e6cb;
}

.dusk-mirage-number,
.dusk-mirage-boolean,
.dusk-mirage-null,
.dusk-mirage-constant,
.dusk-mirage-constant-magic,
.dusk-mirage-enum-case {
    color: #dfbfff;
}

.dusk-mirage-variable-property {
    color: #f28779;
}

.dusk-mirage-variable-this,
.dusk-mirage-attribute,
.dusk-mirage-constant-class {
    color: #d9be98;
}

.dusk-mirage-function-definition {
    color: #ffcd66;
    font-weight: 500;
}

.dusk-mirage-function-call,
.dusk-mirage-tag-attribute {
    color: #ffcd66;
}

.dusk-mirage-class-definition {
    color: #73d0ff;
    font-weight: 500;
}

.dusk-mirage-class-name,
.dusk-mirage-type {
    color: #73d0ff;
}

.dusk-mirage-typehint,
.dusk-mirage-tag {
    color: #5ccfe6;
}
CSS;
    }

    private function lightStylesheet(): string
    {
        return <<<'CSS'
/* Dusk Light Theme */
.alto-highlight {
    background-color: #fcfcfc;
    color: #5c6166;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.dusk-light-comment,
.dusk-light-comment-doc {
    color: #737479;
    font-style: italic;
}

.dusk-light-punctuation,
.dusk-light-variable,
.dusk-light-variable-parameter {
    color: #5c6166;
}

.dusk-light-keyword,
.dusk-light-keyword-declaration,
.dusk-light-keyword-control {
    color: #c25305;
    font-weight: 500;
}

.dusk-light-keyword-operator,
.dusk-light-operator {
    color: #d8391a;
}

.dusk-light-string,
.dusk-light-string-interpolated {
    color: #5f7f00;
}

.dusk-light-regexp {
    color: #2f8267;
}

.dusk-light-number,
.dusk-light-boolean,
.dusk-light-null,
.dusk-light-constant,
.dusk-light-constant-magic,
.dusk-light-enum-case {
    color: #8f5ec1;
}

.dusk-light-variable-property {
    color: #e71818;
}

.dusk-light-variable-this,
.dusk-light-attribute,
.dusk-light-constant-class {
    color: #ab6218;
}

.dusk-light-function-definition {
    color: #9b6c00;
    font-weight: 500;
}

.dusk-light-function-call,
.dusk-light-tag-attribute {
    color: #9b6c00;
}

.dusk-light-class-definition {
    color: #147cb1;
    font-weight: 500;
}

.dusk-light-class-name,
.dusk-light-type {
    color: #147cb1;
}

.dusk-light-typehint,
.dusk-light-tag {
    color: #277e9b;
}
CSS;
    }
}
