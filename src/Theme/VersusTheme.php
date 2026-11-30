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
 * This theme's color palette is inspired by the Visual Studio Code default themes (Dark Modern and Light Modern).
 * Original color scheme © Microsoft Corporation - MIT License
 * https://github.com/microsoft/vscode/tree/main/extensions/theme-defaults
 */

namespace Alto\Code\Highlight\Theme;

use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\ThemeInterface;

/**
 * Versus - color palette inspired by the Visual Studio Code default themes (Dark Modern and Light Modern).
 *
 * Original color scheme © Microsoft Corporation - MIT License
 *
 * @see https://github.com/microsoft/vscode/tree/main/extensions/theme-defaults
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class VersusTheme implements ThemeInterface
{
    public function __construct(
        private readonly bool $dark = true,
    ) {}

    public function getName(): string
    {
        return $this->dark ? 'Versus Dark' : 'Versus Light';
    }

    public function isDark(): bool
    {
        return $this->dark;
    }

    public function getCssClasses(): array
    {
        $prefix = $this->dark ? 'versus-dark-' : 'versus-light-';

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
/* Versus Dark Theme */
.alto-highlight {
    background-color: #1f1f1f;
    color: #cccccc;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.versus-dark-comment,
.versus-dark-comment-doc {
    color: #6a9955;
}

.versus-dark-punctuation {
    color: #cccccc;
}

.versus-dark-keyword,
.versus-dark-keyword-declaration {
    color: #569cd6;
}

.versus-dark-keyword-control {
    color: #c586c0;
}

.versus-dark-keyword-operator {
    color: #569cd6;
}

.versus-dark-operator {
    color: #d4d4d4;
}

.versus-dark-string,
.versus-dark-string-interpolated {
    color: #ce9178;
}

.versus-dark-number {
    color: #b5cea8;
}

.versus-dark-boolean,
.versus-dark-null {
    color: #569cd6;
}

.versus-dark-variable,
.versus-dark-variable-parameter,
.versus-dark-variable-property {
    color: #9cdcfe;
}

.versus-dark-variable-this {
    color: #569cd6;
}

.versus-dark-function-definition {
    color: #dcdcaa;
    font-weight: 500;
}

.versus-dark-function-call {
    color: #dcdcaa;
}

.versus-dark-class-definition {
    color: #4ec9b0;
    font-weight: 500;
}

.versus-dark-class-name {
    color: #4ec9b0;
}

.versus-dark-enum-case {
    color: #4fc1ff;
}

.versus-dark-constant,
.versus-dark-constant-class {
    color: #4fc1ff;
}

.versus-dark-constant-magic {
    color: #569cd6;
}

.versus-dark-attribute {
    color: #4ec9b0;
}

.versus-dark-typehint {
    color: #4ec9b0;
}

.versus-dark-type {
    color: #569cd6;
}
CSS;
    }

    private function lightStylesheet(): string
    {
        return <<<'CSS'
/* Versus Light Theme */
.alto-highlight {
    background-color: #ffffff;
    color: #3b3b3b;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.versus-light-comment,
.versus-light-comment-doc {
    color: #008000;
}

.versus-light-punctuation {
    color: #3b3b3b;
}

.versus-light-keyword,
.versus-light-keyword-declaration {
    color: #0000ff;
}

.versus-light-keyword-control {
    color: #af00db;
}

.versus-light-keyword-operator {
    color: #0000ff;
}

.versus-light-operator {
    color: #000000;
}

.versus-light-string,
.versus-light-string-interpolated {
    color: #a31515;
}

.versus-light-number {
    color: #098658;
}

.versus-light-boolean,
.versus-light-null {
    color: #0000ff;
}

.versus-light-variable,
.versus-light-variable-parameter,
.versus-light-variable-property {
    color: #001080;
}

.versus-light-variable-this {
    color: #0000ff;
}

.versus-light-function-definition {
    color: #795e26;
    font-weight: 500;
}

.versus-light-function-call {
    color: #795e26;
}

.versus-light-class-definition {
    color: #267f99;
    font-weight: 500;
}

.versus-light-class-name {
    color: #267f99;
}

.versus-light-enum-case {
    color: #0070c1;
}

.versus-light-constant,
.versus-light-constant-class {
    color: #0070c1;
}

.versus-light-constant-magic {
    color: #0000ff;
}

.versus-light-attribute {
    color: #267f99;
}

.versus-light-typehint {
    color: #267f99;
}

.versus-light-type {
    color: #800000;
}
CSS;
    }
}
