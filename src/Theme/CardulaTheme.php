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
 * This theme's color palettes are inspired by the Dracula Theme (dark variant)
 * and by Alucard, its official light variant.
 * Original color schemes © Zeno Rocha and Dracula Theme, MIT License
 * https://draculatheme.com
 */

namespace Alto\Code\Highlight\Theme;

use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\ThemeInterface;

/**
 * Cardula, in a dark and a light variant: color palettes inspired by the Dracula Theme
 * and by Alucard, its official light variant.
 *
 * Original Dracula and Alucard color schemes © Zeno Rocha and Dracula Theme, MIT License
 *
 * @see https://draculatheme.com
 * @see https://draculatheme.com/spec
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class CardulaTheme implements ThemeInterface
{
    public function __construct(
        private readonly bool $dark = true,
    ) {}

    public function getName(): string
    {
        return $this->dark ? 'Cardula Dark' : 'Cardula Light';
    }

    public function isDark(): bool
    {
        return $this->dark;
    }

    public function getCssClasses(): array
    {
        $prefix = $this->dark ? 'cardula-dark-' : 'cardula-light-';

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
/* Cardula Dark Theme */
.alto-highlight {
    background-color: #282a36;
    color: #f8f8f2;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.cardula-dark-comment,
.cardula-dark-comment-doc {
    color: #8692b9;
    font-style: italic;
}

.cardula-dark-punctuation {
    color: #f8f8f2;
}

.cardula-dark-keyword,
.cardula-dark-keyword-declaration,
.cardula-dark-keyword-control {
    color: #ff79c6;
    font-weight: 500;
}

.cardula-dark-keyword-operator,
.cardula-dark-operator {
    color: #ff79c6;
}

.cardula-dark-string,
.cardula-dark-string-interpolated {
    color: #f1fa8c;
}

.cardula-dark-number,
.cardula-dark-boolean,
.cardula-dark-null,
.cardula-dark-enum-case {
    color: #bd93f9;
}

.cardula-dark-variable,
.cardula-dark-variable-parameter,
.cardula-dark-variable-property {
    color: #8be9fd;
}

.cardula-dark-variable-this,
.cardula-dark-function-definition {
    color: #50fa7b;
    font-weight: 500;
}

.cardula-dark-function-call {
    color: #50fa7b;
}

.cardula-dark-class-definition {
    color: #ffb86c;
    font-weight: 500;
}

.cardula-dark-class-name,
.cardula-dark-constant,
.cardula-dark-constant-class {
    color: #ffb86c;
}

.cardula-dark-constant-magic,
.cardula-dark-attribute {
    color: #ff79c6;
}

.cardula-dark-typehint,
.cardula-dark-type {
    color: #8be9fd;
}
CSS;
    }

    private function lightStylesheet(): string
    {
        return <<<'CSS'
/* Cardula Light Theme */
.alto-highlight {
    background-color: #fffbeb;
    color: #1f1f1f;
    padding: 1em;
    border-radius: 4px;
    overflow-x: auto;
}

.cardula-light-comment,
.cardula-light-comment-doc {
    color: #6c664b;
    font-style: italic;
}

.cardula-light-punctuation {
    color: #1f1f1f;
}

.cardula-light-keyword,
.cardula-light-keyword-declaration,
.cardula-light-keyword-control {
    color: #a3144d;
    font-weight: 500;
}

.cardula-light-keyword-operator,
.cardula-light-operator {
    color: #a3144d;
}

.cardula-light-string,
.cardula-light-string-interpolated {
    color: #846e15;
}

.cardula-light-number,
.cardula-light-boolean,
.cardula-light-null,
.cardula-light-enum-case {
    color: #644ac9;
}

.cardula-light-variable,
.cardula-light-variable-parameter,
.cardula-light-variable-property {
    color: #036a96;
}

.cardula-light-variable-this,
.cardula-light-function-definition {
    color: #14710a;
    font-weight: 500;
}

.cardula-light-function-call {
    color: #14710a;
}

.cardula-light-class-definition {
    color: #a34d14;
    font-weight: 500;
}

.cardula-light-class-name,
.cardula-light-constant,
.cardula-light-constant-class {
    color: #a34d14;
}

.cardula-light-constant-magic,
.cardula-light-attribute {
    color: #a3144d;
}

.cardula-light-typehint,
.cardula-light-type {
    color: #036a96;
}
CSS;
    }
}
