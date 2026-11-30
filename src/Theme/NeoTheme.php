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
 * This theme's color palette is inspired by Atom's One Dark and One Light syntax themes.
 * Original color scheme © GitHub Inc. - MIT License
 * https://github.com/atom/atom/tree/master/packages/one-dark-syntax
 * https://github.com/atom/atom/tree/master/packages/one-light-syntax
 */

namespace Alto\Code\Highlight\Theme;

use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\ThemeInterface;

/**
 * Neo - color palette inspired by Atom's One Dark and One Light syntax themes.
 *
 * Original color scheme © GitHub Inc. - MIT License
 *
 * @see https://github.com/atom/atom/tree/master/packages/one-dark-syntax
 * @see https://github.com/atom/atom/tree/master/packages/one-light-syntax
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class NeoTheme implements ThemeInterface
{
    public function __construct(
        private readonly bool $dark = true,
    ) {}

    public function getName(): string
    {
        return $this->dark ? 'Neo Dark' : 'Neo Light';
    }

    public function isDark(): bool
    {
        return $this->dark;
    }

    public function getCssClasses(): array
    {
        $prefix = $this->dark ? 'neo-dark-' : 'neo-light-';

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
/* Neo Dark Theme */
.alto-highlight {
    background-color: #282c34;
    color: #abb2bf;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.neo-dark-comment,
.neo-dark-comment-doc {
    color: #8b93a0;
    font-style: italic;
}

.neo-dark-punctuation {
    color: #abb2bf;
}

.neo-dark-keyword,
.neo-dark-keyword-declaration,
.neo-dark-keyword-control {
    color: #c678dd;
}

.neo-dark-keyword-operator {
    color: #c678dd;
}

.neo-dark-operator {
    color: #56b6c2;
}

.neo-dark-string,
.neo-dark-string-interpolated {
    color: #98c379;
}

.neo-dark-number {
    color: #d19a66;
}

.neo-dark-boolean,
.neo-dark-null {
    color: #d19a66;
}

.neo-dark-variable,
.neo-dark-variable-parameter,
.neo-dark-variable-property {
    color: #e17079;
}

.neo-dark-variable-this {
    color: #e17079;
}

.neo-dark-function-definition {
    color: #61afef;
    font-weight: 500;
}

.neo-dark-function-call {
    color: #61afef;
}

.neo-dark-class-definition {
    color: #e5c07b;
    font-weight: 500;
}

.neo-dark-class-name {
    color: #e5c07b;
}

.neo-dark-enum-case {
    color: #d19a66;
}

.neo-dark-constant,
.neo-dark-constant-class {
    color: #d19a66;
}

.neo-dark-constant-magic {
    color: #56b6c2;
}

.neo-dark-attribute {
    color: #61afef;
}

.neo-dark-typehint {
    color: #c678dd;
}

.neo-dark-type {
    color: #61afef;
}
CSS;
    }

    private function lightStylesheet(): string
    {
        return <<<'CSS'
/* Neo Light Theme */
.alto-highlight {
    background-color: #fafafa;
    color: #383a42;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.neo-light-comment,
.neo-light-comment-doc {
    color: #72737b;
    font-style: italic;
}

.neo-light-punctuation {
    color: #383a42;
}

.neo-light-keyword,
.neo-light-keyword-declaration,
.neo-light-keyword-control {
    color: #a626a4;
}

.neo-light-keyword-operator {
    color: #a626a4;
}

.neo-light-operator {
    color: #017bb0;
}

.neo-light-string,
.neo-light-string-interpolated {
    color: #40813f;
}

.neo-light-number {
    color: #a86201;
}

.neo-light-boolean,
.neo-light-null {
    color: #a86201;
}

.neo-light-variable,
.neo-light-variable-parameter,
.neo-light-variable-property {
    color: #db3021;
}

.neo-light-variable-this {
    color: #db3021;
}

.neo-light-function-definition {
    color: #2d6af1;
    font-weight: 500;
}

.neo-light-function-call {
    color: #2d6af1;
}

.neo-light-class-definition {
    color: #a86301;
    font-weight: 500;
}

.neo-light-class-name {
    color: #a86301;
}

.neo-light-enum-case {
    color: #a86201;
}

.neo-light-constant,
.neo-light-constant-class {
    color: #a86201;
}

.neo-light-constant-magic {
    color: #017bb0;
}

.neo-light-attribute {
    color: #2d6af1;
}

.neo-light-typehint {
    color: #a626a4;
}

.neo-light-type {
    color: #2d6af1;
}
CSS;
    }
}
