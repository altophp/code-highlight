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
 * This theme's color palette is inspired by the Night Owl theme.
 * Original color scheme © Sarah Drasner - MIT License
 * https://github.com/sdras/night-owl-vscode-theme
 */

namespace Alto\Code\Highlight\Theme;

use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\ThemeInterface;

/**
 * Eboo - color palette inspired by the Night Owl theme.
 *
 * Eboo Dark draws on Night Owl, Eboo Light on Light Owl.
 *
 * Original Night Owl color scheme © Sarah Drasner - MIT License
 *
 * @see https://github.com/sdras/night-owl-vscode-theme
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class EbooTheme implements ThemeInterface
{
    public function __construct(
        private readonly bool $dark = true,
    ) {}

    public function getName(): string
    {
        return $this->dark ? 'Eboo Dark' : 'Eboo Light';
    }

    public function isDark(): bool
    {
        return $this->dark;
    }

    public function getCssClasses(): array
    {
        $prefix = $this->dark ? 'eboo-dark-' : 'eboo-light-';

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
        return $this->dark ? $this->darkStylesheet() : $this->lightStylesheet();
    }

    private function darkStylesheet(): string
    {
        return <<<'CSS'
/* Eboo Dark Theme */
.alto-highlight {
    background-color: #011627;
    color: #d6deeb;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.eboo-dark-comment,
.eboo-dark-comment-doc {
    color: #6d8383;
    font-style: italic;
}

.eboo-dark-punctuation {
    color: #d6deeb;
}

.eboo-dark-keyword,
.eboo-dark-keyword-declaration,
.eboo-dark-keyword-control {
    color: #c792ea;
    font-weight: 500;
}

.eboo-dark-keyword-operator,
.eboo-dark-operator,
.eboo-dark-variable-parameter,
.eboo-dark-attribute {
    color: #7fdbca;
}

.eboo-dark-string,
.eboo-dark-string-interpolated {
    color: #ecc48d;
}

.eboo-dark-regexp {
    color: #5ca7e4;
}

.eboo-dark-number {
    color: #f78c6c;
}

.eboo-dark-boolean,
.eboo-dark-null {
    color: #ff5874;
}

.eboo-dark-constant,
.eboo-dark-constant-magic,
.eboo-dark-enum-case,
.eboo-dark-constant-class {
    color: #82aaff;
}

.eboo-dark-variable {
    color: #bec5d4;
}

.eboo-dark-variable-property {
    color: #baebe2;
}

.eboo-dark-variable-this {
    color: #41eec6;
}

.eboo-dark-function-definition {
    color: #82aaff;
    font-weight: 500;
}

.eboo-dark-function-call {
    color: #82aaff;
}

.eboo-dark-class-definition {
    color: #ffcb8b;
    font-weight: 500;
}

.eboo-dark-class-name,
.eboo-dark-type {
    color: #ffcb8b;
}

.eboo-dark-typehint,
.eboo-dark-tag-attribute {
    color: #c5e478;
}

.eboo-dark-tag {
    color: #caece6;
}
CSS;
    }

    private function lightStylesheet(): string
    {
        return <<<'CSS'
/* Eboo Light Theme */
.alto-highlight {
    background-color: #fbfbfb;
    color: #403f53;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.eboo-light-comment,
.eboo-light-comment-doc {
    color: #6b748d;
    font-style: italic;
}

.eboo-light-punctuation {
    color: #403f53;
}

.eboo-light-keyword,
.eboo-light-keyword-declaration,
.eboo-light-keyword-control,
.eboo-light-tag {
    color: #994cc3;
    font-weight: 500;
}

.eboo-light-keyword-operator,
.eboo-light-operator,
.eboo-light-variable-parameter,
.eboo-light-variable-property,
.eboo-light-variable-this,
.eboo-light-attribute {
    color: #0a8186;
}

.eboo-light-string,
.eboo-light-string-interpolated {
    color: #c14f4d;
}

.eboo-light-regexp {
    color: #2078c0;
}

.eboo-light-number {
    color: #aa0982;
}

.eboo-light-boolean,
.eboo-light-null {
    color: #bc5353;
}

.eboo-light-constant,
.eboo-light-constant-magic,
.eboo-light-enum-case,
.eboo-light-constant-class {
    color: #4170d4;
}

.eboo-light-variable {
    color: #111111;
}

.eboo-light-function-definition {
    color: #4170d4;
    font-weight: 500;
}

.eboo-light-function-call,
.eboo-light-typehint,
.eboo-light-tag-attribute {
    color: #4170d4;
}

.eboo-light-class-definition {
    color: #111111;
    font-weight: 500;
}

.eboo-light-class-name,
.eboo-light-type {
    color: #111111;
}
CSS;
    }
}
