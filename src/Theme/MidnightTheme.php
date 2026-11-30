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
 * This theme's color palettes are inspired by the Noctis (dark) and Noctis Lux (light) themes.
 * Original color schemes © Liviu Schera, MIT License
 * https://github.com/liviuschera/noctis
 */

namespace Alto\Code\Highlight\Theme;

use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\ThemeInterface;

/**
 * Midnight, in a dark and a light variant: color palettes inspired by the Noctis theme
 * (dark) and the Noctis Lux theme (light).
 *
 * Original Noctis and Noctis Lux color schemes © Liviu Schera, MIT License
 *
 * @see https://github.com/liviuschera/noctis
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class MidnightTheme implements ThemeInterface
{
    public function __construct(
        private readonly bool $dark = true,
    ) {}

    public function getName(): string
    {
        return $this->dark ? 'Midnight Dark' : 'Midnight Light';
    }

    public function isDark(): bool
    {
        return $this->dark;
    }

    public function getCssClasses(): array
    {
        $prefix = $this->dark ? 'midnight-dark-' : 'midnight-light-';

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
            [Scope::RegExp, 'constant'],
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
            [Scope::TagName, 'keyword'],
            [Scope::TagAttributeName, 'variable'],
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
        return $this->dark ? $this->darkStylesheet() : $this->lightStylesheet();
    }

    private function darkStylesheet(): string
    {
        return <<<'CSS'
/* Midnight Dark Theme */
.alto-highlight {
    background-color: #052529;
    color: #b2cacd;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.midnight-dark-comment,
.midnight-dark-comment-doc {
    color: #628f95;
    font-style: italic;
}

.midnight-dark-punctuation {
    color: #b2cacd;
}

.midnight-dark-keyword,
.midnight-dark-keyword-declaration,
.midnight-dark-keyword-control {
    color: #df769b;
    font-weight: 500;
}

.midnight-dark-keyword-operator,
.midnight-dark-operator {
    color: #df769b;
}

.midnight-dark-string {
    color: #49e9a6;
}

.midnight-dark-string-interpolated {
    color: #16b673;
}

.midnight-dark-number,
.midnight-dark-boolean,
.midnight-dark-null {
    color: #8577ee;
}

.midnight-dark-variable,
.midnight-dark-variable-parameter,
.midnight-dark-variable-property {
    color: #e4b781;
}

.midnight-dark-variable-this {
    color: #e66533;
}

.midnight-dark-function-definition {
    color: #16a3b6;
    font-weight: 500;
}

.midnight-dark-function-call,
.midnight-dark-attribute {
    color: #16a3b6;
}

.midnight-dark-class-definition {
    color: #49ace9;
    font-weight: 500;
}

.midnight-dark-class-name {
    color: #49ace9;
}

.midnight-dark-enum-case,
.midnight-dark-constant,
.midnight-dark-constant-magic,
.midnight-dark-constant-class {
    color: #d5971a;
}

.midnight-dark-typehint {
    color: #d67e5c;
}

.midnight-dark-type {
    color: #df769b;
}
CSS;
    }

    private function lightStylesheet(): string
    {
        return <<<'CSS'
/* Midnight Light Theme */
.alto-highlight {
    background-color: #fef8ec;
    color: #005661;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.midnight-light-comment,
.midnight-light-comment-doc {
    color: #5c7777;
    font-style: italic;
}

.midnight-light-punctuation {
    color: #005661;
}

.midnight-light-keyword,
.midnight-light-keyword-declaration,
.midnight-light-keyword-control {
    color: #e30050;
    font-weight: 500;
}

.midnight-light-keyword-operator,
.midnight-light-operator {
    color: #e30050;
}

.midnight-light-string,
.midnight-light-string-interpolated {
    color: #00844d;
}

.midnight-light-number,
.midnight-light-boolean,
.midnight-light-null {
    color: #5842ff;
}

.midnight-light-variable,
.midnight-light-variable-parameter,
.midnight-light-variable-property {
    color: #ac5f00;
}

.midnight-light-variable-this {
    color: #d23b00;
}

.midnight-light-function-definition {
    color: #007e8e;
    font-weight: 500;
}

.midnight-light-function-call,
.midnight-light-attribute {
    color: #007e8e;
}

.midnight-light-class-definition {
    color: #0077c1;
    font-weight: 500;
}

.midnight-light-class-name {
    color: #0077c1;
}

.midnight-light-enum-case,
.midnight-light-constant,
.midnight-light-constant-magic,
.midnight-light-constant-class {
    color: #887100;
}

.midnight-light-typehint {
    color: #a56147;
}

.midnight-light-type {
    color: #e30050;
}
CSS;
    }
}
