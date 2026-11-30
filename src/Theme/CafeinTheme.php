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
 * This theme's color palette is inspired by the Catppuccin palette.
 * Original color scheme © Catppuccin - MIT License
 * https://github.com/catppuccin/palette
 */

namespace Alto\Code\Highlight\Theme;

use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\ThemeInterface;

/**
 * Cafein - color palette inspired by the Catppuccin palette.
 *
 * Cafein Dark draws on the Mocha flavor, Cafein Light on the Latte flavor.
 *
 * Original Catppuccin color scheme © Catppuccin - MIT License
 *
 * @see https://github.com/catppuccin/palette
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class CafeinTheme implements ThemeInterface
{
    public function __construct(
        private readonly bool $dark = true,
    ) {}

    public function getName(): string
    {
        return $this->dark ? 'Cafein Dark' : 'Cafein Light';
    }

    public function isDark(): bool
    {
        return $this->dark;
    }

    public function getCssClasses(): array
    {
        $prefix = $this->dark ? 'cafein-dark-' : 'cafein-light-';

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
/* Cafein Dark Theme */
.alto-highlight {
    background-color: #1e1e2e;
    color: #cdd6f4;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.cafein-dark-comment,
.cafein-dark-comment-doc {
    color: #9399b2;
    font-style: italic;
}

.cafein-dark-punctuation {
    color: #9399b2;
}

.cafein-dark-keyword,
.cafein-dark-keyword-declaration,
.cafein-dark-keyword-control {
    color: #cba6f7;
    font-weight: 500;
}

.cafein-dark-keyword-operator,
.cafein-dark-operator {
    color: #89dceb;
}

.cafein-dark-string,
.cafein-dark-string-interpolated {
    color: #a6e3a1;
}

.cafein-dark-regexp {
    color: #f5c2e7;
}

.cafein-dark-number,
.cafein-dark-boolean,
.cafein-dark-null,
.cafein-dark-constant {
    color: #fab387;
}

.cafein-dark-constant-magic,
.cafein-dark-variable-this {
    color: #f38ba8;
}

.cafein-dark-enum-case {
    color: #94e2d5;
}

.cafein-dark-variable {
    color: #cdd6f4;
}

.cafein-dark-variable-parameter {
    color: #eba0ac;
}

.cafein-dark-variable-property {
    color: #b4befe;
}

.cafein-dark-function-definition {
    color: #89b4fa;
    font-weight: 500;
}

.cafein-dark-function-call,
.cafein-dark-tag {
    color: #89b4fa;
}

.cafein-dark-class-definition {
    color: #f9e2af;
    font-weight: 500;
}

.cafein-dark-class-name,
.cafein-dark-type,
.cafein-dark-tag-attribute {
    color: #f9e2af;
}

.cafein-dark-typehint {
    color: #cba6f7;
}

.cafein-dark-attribute,
.cafein-dark-constant-class {
    color: #f5c2e7;
}
CSS;
    }

    private function lightStylesheet(): string
    {
        return <<<'CSS'
/* Cafein Light Theme */
.alto-highlight {
    background-color: #eff1f5;
    color: #4c4f69;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.cafein-light-comment,
.cafein-light-comment-doc {
    color: #6a6d81;
    font-style: italic;
}

.cafein-light-punctuation {
    color: #6a6d81;
}

.cafein-light-keyword,
.cafein-light-keyword-declaration,
.cafein-light-keyword-control {
    color: #8839ef;
    font-weight: 500;
}

.cafein-light-keyword-operator,
.cafein-light-operator {
    color: #0376a3;
}

.cafein-light-string,
.cafein-light-string-interpolated {
    color: #327d22;
}

.cafein-light-regexp {
    color: #c81f9b;
}

.cafein-light-number,
.cafein-light-boolean,
.cafein-light-null,
.cafein-light-constant {
    color: #bf4701;
}

.cafein-light-constant-magic,
.cafein-light-variable-this {
    color: #d20f39;
}

.cafein-light-enum-case {
    color: #137a80;
}

.cafein-light-variable {
    color: #4c4f69;
}

.cafein-light-variable-parameter {
    color: #d71d2d;
}

.cafein-light-variable-property {
    color: #3f5bfc;
}

.cafein-light-function-definition {
    color: #1962f5;
    font-weight: 500;
}

.cafein-light-function-call,
.cafein-light-tag {
    color: #1962f5;
}

.cafein-light-class-definition {
    color: #996214;
    font-weight: 500;
}

.cafein-light-class-name,
.cafein-light-type,
.cafein-light-tag-attribute {
    color: #996214;
}

.cafein-light-typehint {
    color: #8839ef;
}

.cafein-light-attribute,
.cafein-light-constant-class {
    color: #c81f9b;
}
CSS;
    }
}
