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
 * This theme's color palette is based on the GitHub Primer color system.
 * Color palette © GitHub, Inc. — MIT License
 * https://github.com/primer/primitives
 */

namespace Alto\Code\Highlight\Theme;

use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\ThemeInterface;

/**
 * GitHub — dark and light variants based on the GitHub Primer color system.
 *
 * Color palette © GitHub, Inc. — MIT License
 *
 * @see https://github.com/primer/primitives
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class GitHubTheme implements ThemeInterface
{
    public function __construct(
        private readonly bool $dark = true,
    ) {}

    public function getName(): string
    {
        return $this->dark ? 'GitHub Dark' : 'GitHub Light';
    }

    public function isDark(): bool
    {
        return $this->dark;
    }

    public function getCssClasses(): array
    {
        $prefix = $this->dark ? 'github-dark-' : 'github-light-';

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
            [Scope::CommentTask, 'comment-task'],
            [Scope::Keyword, 'keyword'],
            [Scope::KeywordDeclaration, 'keyword-declaration'],
            [Scope::KeywordOperator, 'keyword-operator'],
            [Scope::KeywordControl, 'keyword-control'],
            [Scope::StorageModifier, 'storage-modifier'],
            [Scope::Operator, 'operator'],
            [Scope::Punctuation, 'punctuation'],
            [Scope::String, 'string'],
            [Scope::StringInterpolated, 'string-interpolated'],
            [Scope::StringTemplateExpression, 'string-template-expression'],
            [Scope::Number, 'number'],
            [Scope::Boolean, 'boolean'],
            [Scope::Null, 'null'],
            [Scope::RegExp, 'regexp'],
            [Scope::Constant, 'constant'],
            [Scope::BuiltInConstant, 'constant-builtin'],
            [Scope::EnumCase, 'enum-case'],
            [Scope::Variable, 'variable'],
            [Scope::VariableParameter, 'variable-parameter'],
            [Scope::VariableProperty, 'variable-property'],
            [Scope::VariableThis, 'variable-this'],
            [Scope::NamespaceName, 'namespace'],
            [Scope::TypeDefinition, 'type-definition'],
            [Scope::TypeReference, 'type-reference'],
            [Scope::BuiltInType, 'builtin-type'],
            [Scope::FunctionDefinition, 'function-definition'],
            [Scope::FunctionCall, 'function-call'],
            [Scope::FunctionBuiltin, 'function-builtin'],
            [Scope::AttributeName, 'attribute'],
            [Scope::AttributeValue, 'attribute-value'],
            [Scope::TagName, 'tag-name'],
            [Scope::TagAttributeName, 'tag-attribute-name'],
            [Scope::TagAttributeValue, 'tag-attribute-value'],
            [Scope::MarkupText, 'markup-text'],
            [Scope::SectionName, 'section-name'],
            [Scope::DiffAdded, 'diff-added'],
            [Scope::DiffRemoved, 'diff-removed'],
            [Scope::DiffChanged, 'diff-changed'],
            [Scope::Meta, 'meta'],
            [Scope::DiagnosticError, 'diagnostic-error'],
            [Scope::DiagnosticWarning, 'diagnostic-warning'],
            [Scope::DiagnosticInfo, 'diagnostic-info'],
            [Scope::SupportType, 'support-type'],
            [Scope::SupportFunction, 'support-function'],
            [Scope::SupportConstant, 'support-constant'],
            [Scope::Whitespace, ''],
        ];
    }

    public function getStylesheet(): string
    {
        return $this->dark ? $this->darkStylesheet() : $this->lightStylesheet();
    }

    private function darkStylesheet(): string
    {
        return <<<'CSS'
/* GitHub Dark Theme */
.alto-highlight {
    background-color: #0d1117;
    color: #e6edf3;
    padding: 1em;
    border-radius: 6px;
    overflow-x: auto;
    font-family: ui-monospace, SFMono-Regular, "SF Mono", Menlo, Consolas, "Liberation Mono", monospace;
    font-size: 85%;
    line-height: 1.45;
}

.github-dark-operator,
.github-dark-punctuation,
.github-dark-string-template-expression,
.github-dark-variable,
.github-dark-variable-parameter,
.github-dark-variable-this,
.github-dark-namespace,
.github-dark-type-definition,
.github-dark-type-reference,
.github-dark-builtin-type,
.github-dark-attribute-value,
.github-dark-markup-text,
.github-dark-support-type {
    color: inherit;
}

.github-dark-comment,
.github-dark-comment-doc,
.github-dark-comment-task {
    color: #8b949e;
}

.github-dark-keyword,
.github-dark-keyword-declaration,
.github-dark-keyword-operator,
.github-dark-keyword-control,
.github-dark-storage-modifier {
    color: #ff7b72;
}

.github-dark-number,
.github-dark-boolean,
.github-dark-null,
.github-dark-constant,
.github-dark-constant-builtin,
.github-dark-enum-case,
.github-dark-variable-property,
.github-dark-attribute,
.github-dark-diagnostic-warning,
.github-dark-diagnostic-info,
.github-dark-support-constant {
    color: #79c0ff;
}

.github-dark-string,
.github-dark-string-interpolated,
.github-dark-regexp,
.github-dark-tag-attribute-value {
    color: #a5d6ff;
}

.github-dark-function-definition,
.github-dark-function-call,
.github-dark-function-builtin,
.github-dark-tag-attribute-name,
.github-dark-section-name,
.github-dark-meta,
.github-dark-support-function {
    color: #d2a8ff;
}

.github-dark-tag-name {
    color: #7ee787;
}

.github-dark-diff-added {
    color: #3fb950;
    background-color: rgba(63, 185, 80, 0.1);
}

.github-dark-diff-removed,
.github-dark-diagnostic-error {
    color: #f85149;
    background-color: rgba(248, 81, 73, 0.1);
}

.github-dark-diff-changed {
    color: #d29922;
    background-color: rgba(210, 153, 34, 0.1);
}

/* Per language, as github.com colours it */
.language-c .github-dark-attribute,
.language-c .github-dark-constant-builtin,
.language-cpp .github-dark-enum-case,
.language-cpp .github-dark-variable-property,
.language-dockerfile .github-dark-number,
.language-go .github-dark-function-builtin,
.language-go .github-dark-function-call,
.language-go .github-dark-function-definition,
.language-ini .github-dark-number,
.language-kotlin .github-dark-attribute,
.language-kotlin .github-dark-function-builtin,
.language-kotlin .github-dark-function-call,
.language-kotlin .github-dark-keyword,
.language-kotlin .github-dark-variable-property,
.language-makefile .github-dark-function-call,
.language-markdown .github-dark-keyword,
.language-markdown .github-dark-keyword-control,
.language-php .github-dark-constant,
.language-rst .github-dark-tag-name,
.language-ruby .github-dark-function-call,
.language-ruby .github-dark-keyword,
.language-ruby .github-dark-keyword-operator,
.language-rust .github-dark-function-builtin,
.language-toml .github-dark-attribute,
.language-typescript .github-dark-attribute {
    color: inherit;
}

.language-bash .github-dark-operator,
.language-sh .github-dark-operator,
.language-zsh .github-dark-operator,
.language-cpp .github-dark-attribute,
.language-cpp .github-dark-builtin-type,
.language-csharp .github-dark-builtin-type,
.language-dotenv .github-dark-operator,
.language-kotlin .github-dark-operator,
.language-markdown .github-dark-operator,
.language-rst .github-dark-function-call {
    color: #ff7b72;
}

.language-bash .github-dark-function-call,
.language-sh .github-dark-function-call,
.language-zsh .github-dark-function-call,
.language-c .github-dark-operator,
.language-cpp .github-dark-function-call,
.language-csharp .github-dark-operator,
.language-css .github-dark-operator,
.language-css .github-dark-tag-name,
.language-dotenv .github-dark-variable,
.language-go .github-dark-operator,
.language-html .github-dark-operator,
.language-html .github-dark-tag-attribute-name,
.language-http .github-dark-variable,
.language-javascript .github-dark-operator,
.language-javascript .github-dark-regexp,
.language-kotlin .github-dark-builtin-type,
.language-kotlin .github-dark-variable-this,
.language-makefile .github-dark-function-builtin,
.language-makefile .github-dark-meta,
.language-python .github-dark-operator,
.language-rst .github-dark-keyword,
.language-rst .github-dark-string,
.language-scss .github-dark-attribute-value,
.language-scss .github-dark-function-call,
.language-swift .github-dark-operator,
.language-twig .github-dark-function-call,
.language-typescript .github-dark-operator {
    color: #79c0ff;
}

.language-css .github-dark-constant-builtin,
.language-dotenv .github-dark-boolean,
.language-dotenv .github-dark-number,
.language-html .github-dark-constant-builtin,
.language-http .github-dark-type-reference,
.language-ini .github-dark-boolean,
.language-ini .github-dark-constant,
.language-ini .github-dark-null,
.language-ini .github-dark-punctuation,
.language-ini .github-dark-section-name,
.language-makefile .github-dark-punctuation,
.language-markdown .github-dark-attribute-value,
.language-markdown .github-dark-function-call,
.language-markdown .github-dark-number,
.language-markdown .github-dark-punctuation,
.language-rst .github-dark-attribute-value,
.language-yaml .github-dark-function-call,
.language-yaml .github-dark-keyword,
.language-yaml .github-dark-variable {
    color: #a5d6ff;
}

.language-kotlin .github-dark-constant,
.language-kotlin .github-dark-enum-case,
.language-kotlin .github-dark-string-template-expression,
.language-kotlin .github-dark-type-definition,
.language-kotlin .github-dark-type-reference,
.language-markdown .github-dark-attribute,
.language-python .github-dark-attribute,
.language-rst .github-dark-variable,
.language-scss .github-dark-tag-name {
    color: #d2a8ff;
}

.language-dotenv .github-dark-constant,
.language-http .github-dark-constant,
.language-javascript .github-dark-type-definition,
.language-javascript .github-dark-type-reference,
.language-php .github-dark-namespace,
.language-ruby .github-dark-type-definition,
.language-ruby .github-dark-type-reference,
.language-rust .github-dark-type-reference,
.language-scss .github-dark-string-template-expression,
.language-scss .github-dark-variable {
    color: #ffa657;
}

.language-json .github-dark-attribute,
.language-php .github-dark-meta,
.language-rst .github-dark-constant,
.language-scss .github-dark-operator,
.language-yaml .github-dark-constant {
    color: #7ee787;
}
CSS;
    }

    private function lightStylesheet(): string
    {
        return <<<'CSS'
/* GitHub Light Theme */
.alto-highlight {
    background-color: #ffffff;
    color: #24292e;
    padding: 1em;
    border-radius: 6px;
    overflow-x: auto;
    font-family: ui-monospace, SFMono-Regular, "SF Mono", Menlo, Consolas, "Liberation Mono", monospace;
    font-size: 85%;
    line-height: 1.45;
}

.github-light-operator,
.github-light-punctuation,
.github-light-string-template-expression,
.github-light-variable,
.github-light-variable-parameter,
.github-light-variable-this,
.github-light-namespace,
.github-light-type-definition,
.github-light-type-reference,
.github-light-builtin-type,
.github-light-attribute-value,
.github-light-markup-text,
.github-light-support-type {
    color: inherit;
}

.github-light-comment,
.github-light-comment-doc,
.github-light-comment-task {
    color: #6e7781;
}

.github-light-keyword,
.github-light-keyword-declaration,
.github-light-keyword-operator,
.github-light-keyword-control,
.github-light-storage-modifier {
    color: #cf222e;
}

.github-light-number,
.github-light-boolean,
.github-light-null,
.github-light-constant,
.github-light-constant-builtin,
.github-light-enum-case,
.github-light-variable-property,
.github-light-attribute,
.github-light-diagnostic-warning,
.github-light-diagnostic-info,
.github-light-support-constant {
    color: #0550ae;
}

.github-light-string,
.github-light-string-interpolated,
.github-light-regexp,
.github-light-tag-attribute-value {
    color: #0a3069;
}

.github-light-function-definition,
.github-light-function-call,
.github-light-function-builtin,
.github-light-tag-attribute-name,
.github-light-section-name,
.github-light-meta,
.github-light-support-function {
    color: #8250df;
}

.github-light-tag-name {
    color: #116329;
}

.github-light-diff-added {
    color: #116329;
    background-color: #dafbe1;
}

.github-light-diff-removed,
.github-light-diagnostic-error {
    color: #82071e;
    background-color: #ffebe9;
}

.github-light-diff-changed {
    color: #953800;
    background-color: #fdf8e1;
}

/* Per language, as github.com colours it */
.language-c .github-light-attribute,
.language-c .github-light-constant-builtin,
.language-cpp .github-light-enum-case,
.language-cpp .github-light-variable-property,
.language-dockerfile .github-light-number,
.language-go .github-light-function-builtin,
.language-go .github-light-function-call,
.language-go .github-light-function-definition,
.language-ini .github-light-number,
.language-kotlin .github-light-attribute,
.language-kotlin .github-light-function-builtin,
.language-kotlin .github-light-function-call,
.language-kotlin .github-light-keyword,
.language-kotlin .github-light-variable-property,
.language-makefile .github-light-function-call,
.language-markdown .github-light-keyword,
.language-markdown .github-light-keyword-control,
.language-php .github-light-constant,
.language-rst .github-light-tag-name,
.language-ruby .github-light-function-call,
.language-ruby .github-light-keyword,
.language-ruby .github-light-keyword-operator,
.language-rust .github-light-function-builtin,
.language-toml .github-light-attribute,
.language-typescript .github-light-attribute {
    color: inherit;
}

.language-bash .github-light-operator,
.language-sh .github-light-operator,
.language-zsh .github-light-operator,
.language-cpp .github-light-attribute,
.language-cpp .github-light-builtin-type,
.language-csharp .github-light-builtin-type,
.language-dotenv .github-light-operator,
.language-kotlin .github-light-operator,
.language-markdown .github-light-operator,
.language-rst .github-light-function-call {
    color: #cf222e;
}

.language-bash .github-light-function-call,
.language-sh .github-light-function-call,
.language-zsh .github-light-function-call,
.language-c .github-light-operator,
.language-cpp .github-light-function-call,
.language-csharp .github-light-operator,
.language-css .github-light-operator,
.language-css .github-light-tag-name,
.language-dotenv .github-light-variable,
.language-go .github-light-operator,
.language-html .github-light-operator,
.language-html .github-light-tag-attribute-name,
.language-http .github-light-variable,
.language-javascript .github-light-operator,
.language-javascript .github-light-regexp,
.language-kotlin .github-light-builtin-type,
.language-kotlin .github-light-variable-this,
.language-makefile .github-light-function-builtin,
.language-makefile .github-light-meta,
.language-python .github-light-operator,
.language-rst .github-light-keyword,
.language-rst .github-light-string,
.language-scss .github-light-attribute-value,
.language-scss .github-light-function-call,
.language-swift .github-light-operator,
.language-twig .github-light-function-call,
.language-typescript .github-light-operator {
    color: #0550ae;
}

.language-css .github-light-constant-builtin,
.language-dotenv .github-light-boolean,
.language-dotenv .github-light-number,
.language-html .github-light-constant-builtin,
.language-http .github-light-type-reference,
.language-ini .github-light-boolean,
.language-ini .github-light-constant,
.language-ini .github-light-null,
.language-ini .github-light-punctuation,
.language-ini .github-light-section-name,
.language-makefile .github-light-punctuation,
.language-markdown .github-light-attribute-value,
.language-markdown .github-light-function-call,
.language-markdown .github-light-number,
.language-markdown .github-light-punctuation,
.language-rst .github-light-attribute-value,
.language-yaml .github-light-function-call,
.language-yaml .github-light-keyword,
.language-yaml .github-light-variable {
    color: #0a3069;
}

.language-kotlin .github-light-constant,
.language-kotlin .github-light-enum-case,
.language-kotlin .github-light-string-template-expression,
.language-kotlin .github-light-type-definition,
.language-kotlin .github-light-type-reference,
.language-markdown .github-light-attribute,
.language-python .github-light-attribute,
.language-rst .github-light-variable,
.language-scss .github-light-tag-name {
    color: #8250df;
}

.language-dotenv .github-light-constant,
.language-http .github-light-constant,
.language-javascript .github-light-type-definition,
.language-javascript .github-light-type-reference,
.language-php .github-light-namespace,
.language-ruby .github-light-type-definition,
.language-ruby .github-light-type-reference,
.language-rust .github-light-type-reference,
.language-scss .github-light-string-template-expression,
.language-scss .github-light-variable {
    color: #953800;
}

.language-json .github-light-attribute,
.language-php .github-light-meta,
.language-rst .github-light-constant,
.language-scss .github-light-operator,
.language-yaml .github-light-constant {
    color: #116329;
}
CSS;
    }
}
