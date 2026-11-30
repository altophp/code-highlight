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
 * This theme's color palette is inspired by the Tokyo Night theme (Night and Light variants).
 * Original color scheme © Enkia - MIT License
 * https://github.com/enkia/tokyo-night-vscode-theme
 */

namespace Alto\Code\Highlight\Theme;

use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\ThemeInterface;

/**
 * Edo - color palette inspired by the Tokyo Night theme (Night and Light variants).
 *
 * Original color scheme © Enkia - MIT License
 *
 * @see https://github.com/enkia/tokyo-night-vscode-theme
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class EdoTheme implements ThemeInterface
{
    public function __construct(
        private readonly bool $dark = true,
    ) {}

    public function getName(): string
    {
        return $this->dark ? 'Edo Night' : 'Edo Day';
    }

    public function isDark(): bool
    {
        return $this->dark;
    }

    public function getCssClasses(): array
    {
        $prefix = $this->dark ? 'edo-night-' : 'edo-day-';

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
/* Edo Night Theme */
.alto-highlight {
    background-color: #1a1b26;
    color: #a9b1d6;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.edo-night-comment,
.edo-night-comment-doc {
    color: #7982a8;
    font-style: italic;
}

.edo-night-punctuation {
    color: #9abdf5;
}

.edo-night-keyword,
.edo-night-keyword-declaration,
.edo-night-keyword-control {
    color: #bb9af7;
}

.edo-night-keyword-operator {
    color: #bb9af7;
}

.edo-night-operator {
    color: #89ddff;
}

.edo-night-string,
.edo-night-string-interpolated {
    color: #9ece6a;
}

.edo-night-number {
    color: #ff9e64;
}

.edo-night-boolean,
.edo-night-null {
    color: #ff9e64;
}

.edo-night-variable {
    color: #c0caf5;
}

.edo-night-variable-parameter {
    color: #e0af68;
}

.edo-night-variable-property {
    color: #7dcfff;
}

.edo-night-variable-this {
    color: #f7768e;
}

.edo-night-function-definition {
    color: #7aa2f7;
    font-weight: 500;
}

.edo-night-function-call {
    color: #7aa2f7;
}

.edo-night-class-definition {
    color: #0db9d7;
    font-weight: 500;
}

.edo-night-class-name {
    color: #0db9d7;
}

.edo-night-enum-case {
    color: #e0af68;
}

.edo-night-constant,
.edo-night-constant-class {
    color: #e0af68;
}

.edo-night-constant-magic {
    color: #0db9d7;
}

.edo-night-attribute {
    color: #7aa2f7;
}

.edo-night-typehint {
    color: #0db9d7;
}

.edo-night-type {
    color: #7aa2f7;
}
CSS;
    }

    private function lightStylesheet(): string
    {
        return <<<'CSS'
/* Edo Day Theme */
.alto-highlight {
    background-color: #e6e7ed;
    color: #343b59;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.edo-day-comment,
.edo-day-comment-doc {
    color: #656871;
    font-style: italic;
}

.edo-day-punctuation {
    color: #484c61;
}

.edo-day-keyword,
.edo-day-keyword-declaration,
.edo-day-keyword-control {
    color: #65359d;
}

.edo-day-keyword-operator {
    color: #65359d;
}

.edo-day-operator {
    color: #006c86;
}

.edo-day-string,
.edo-day-string-interpolated {
    color: #385f0d;
}

.edo-day-number {
    color: #965027;
}

.edo-day-boolean,
.edo-day-null {
    color: #965027;
}

.edo-day-variable {
    color: #343b58;
}

.edo-day-variable-parameter {
    color: #8f5e15;
}

.edo-day-variable-property {
    color: #0f4b6e;
}

.edo-day-variable-this {
    color: #8c4351;
}

.edo-day-function-definition {
    color: #2959aa;
    font-weight: 500;
}

.edo-day-function-call {
    color: #2959aa;
}

.edo-day-class-definition {
    color: #006c86;
    font-weight: 500;
}

.edo-day-class-name {
    color: #006c86;
}

.edo-day-enum-case {
    color: #8f5e15;
}

.edo-day-constant,
.edo-day-constant-class {
    color: #8f5e15;
}

.edo-day-constant-magic {
    color: #006c86;
}

.edo-day-attribute {
    color: #2959aa;
}

.edo-day-typehint {
    color: #006c86;
}

.edo-day-type {
    color: #2959aa;
}
CSS;
    }
}
