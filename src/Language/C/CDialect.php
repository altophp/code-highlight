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

namespace Alto\Code\Highlight\Language\C;

use Alto\Code\Highlight\Scope;

/**
 * Language rules that differ between C and C++.
 *
 * C follows C17, plus the C23 spellings that C17 code already uses through
 * standard headers (`bool`, `true`, `false`, `alignas`, `static_assert`,
 * `thread_local`) and the C23 keywords `constexpr`, `nullptr` and `typeof`.
 * C++ follows C++20.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
enum CDialect
{
    case C;
    case Cpp;

    /**
     * Keywords reserved by both languages, with their scope.
     */
    private const array SHARED_KEYWORDS = [
        'alignas' => Scope::StorageModifier,
        'const' => Scope::StorageModifier,
        'constexpr' => Scope::StorageModifier,
        'extern' => Scope::StorageModifier,
        'inline' => Scope::StorageModifier,
        'register' => Scope::StorageModifier,
        'static' => Scope::StorageModifier,
        'thread_local' => Scope::StorageModifier,
        'volatile' => Scope::StorageModifier,
        '_Alignas' => Scope::StorageModifier,
        '_Atomic' => Scope::StorageModifier,
        '_Noreturn' => Scope::StorageModifier,
        '_Thread_local' => Scope::StorageModifier,
        '__inline' => Scope::StorageModifier,
        '__inline__' => Scope::StorageModifier,
        '__restrict' => Scope::StorageModifier,
        '__restrict__' => Scope::StorageModifier,
        '__volatile__' => Scope::StorageModifier,

        'bool' => Scope::BuiltInType,
        'char' => Scope::BuiltInType,
        'double' => Scope::BuiltInType,
        'float' => Scope::BuiltInType,
        'int' => Scope::BuiltInType,
        'long' => Scope::BuiltInType,
        'short' => Scope::BuiltInType,
        'signed' => Scope::BuiltInType,
        'unsigned' => Scope::BuiltInType,
        'void' => Scope::BuiltInType,
        '_BitInt' => Scope::BuiltInType,
        '_Bool' => Scope::BuiltInType,
        '_Complex' => Scope::BuiltInType,
        '_Decimal32' => Scope::BuiltInType,
        '_Decimal64' => Scope::BuiltInType,
        '_Decimal128' => Scope::BuiltInType,
        '_Imaginary' => Scope::BuiltInType,

        'enum' => Scope::KeywordDeclaration,
        'struct' => Scope::KeywordDeclaration,
        'typedef' => Scope::KeywordDeclaration,
        'union' => Scope::KeywordDeclaration,

        'break' => Scope::KeywordControl,
        'case' => Scope::KeywordControl,
        'continue' => Scope::KeywordControl,
        'default' => Scope::KeywordControl,
        'do' => Scope::KeywordControl,
        'else' => Scope::KeywordControl,
        'for' => Scope::KeywordControl,
        'goto' => Scope::KeywordControl,
        'if' => Scope::KeywordControl,
        'return' => Scope::KeywordControl,
        'switch' => Scope::KeywordControl,
        'while' => Scope::KeywordControl,

        'alignof' => Scope::KeywordOperator,
        'sizeof' => Scope::KeywordOperator,
        '_Alignof' => Scope::KeywordOperator,
        '_Generic' => Scope::KeywordOperator,
        '__typeof__' => Scope::KeywordOperator,

        'asm' => Scope::Keyword,
        'static_assert' => Scope::Keyword,
        '_Static_assert' => Scope::Keyword,
        '__asm__' => Scope::Keyword,
        '__attribute__' => Scope::Keyword,
        '__declspec' => Scope::Keyword,
        '__extension__' => Scope::Keyword,
    ];

    /**
     * Keywords reserved by C only.
     */
    private const array C_KEYWORDS = [
        'auto' => Scope::StorageModifier,
        'restrict' => Scope::StorageModifier,
        'typeof' => Scope::KeywordOperator,
        'typeof_unqual' => Scope::KeywordOperator,
    ];

    /**
     * Keywords reserved by C++ only.
     */
    private const array CPP_KEYWORDS = [
        'consteval' => Scope::StorageModifier,
        'constinit' => Scope::StorageModifier,
        'explicit' => Scope::StorageModifier,
        'friend' => Scope::StorageModifier,
        'mutable' => Scope::StorageModifier,
        'private' => Scope::StorageModifier,
        'protected' => Scope::StorageModifier,
        'public' => Scope::StorageModifier,
        'virtual' => Scope::StorageModifier,

        'auto' => Scope::BuiltInType,
        'char8_t' => Scope::BuiltInType,
        'char16_t' => Scope::BuiltInType,
        'char32_t' => Scope::BuiltInType,
        'wchar_t' => Scope::BuiltInType,

        'class' => Scope::KeywordDeclaration,
        'concept' => Scope::KeywordDeclaration,
        'export' => Scope::KeywordDeclaration,
        'namespace' => Scope::KeywordDeclaration,
        'template' => Scope::KeywordDeclaration,
        'typename' => Scope::KeywordDeclaration,
        'using' => Scope::KeywordDeclaration,

        'catch' => Scope::KeywordControl,
        'co_await' => Scope::KeywordControl,
        'co_return' => Scope::KeywordControl,
        'co_yield' => Scope::KeywordControl,
        'throw' => Scope::KeywordControl,
        'try' => Scope::KeywordControl,

        'and' => Scope::KeywordOperator,
        'and_eq' => Scope::KeywordOperator,
        'bitand' => Scope::KeywordOperator,
        'bitor' => Scope::KeywordOperator,
        'compl' => Scope::KeywordOperator,
        'const_cast' => Scope::KeywordOperator,
        'decltype' => Scope::KeywordOperator,
        'delete' => Scope::KeywordOperator,
        'dynamic_cast' => Scope::KeywordOperator,
        'new' => Scope::KeywordOperator,
        'noexcept' => Scope::KeywordOperator,
        'not' => Scope::KeywordOperator,
        'not_eq' => Scope::KeywordOperator,
        'or' => Scope::KeywordOperator,
        'or_eq' => Scope::KeywordOperator,
        'reinterpret_cast' => Scope::KeywordOperator,
        'static_cast' => Scope::KeywordOperator,
        'typeid' => Scope::KeywordOperator,
        'xor' => Scope::KeywordOperator,
        'xor_eq' => Scope::KeywordOperator,

        'operator' => Scope::Keyword,
        'requires' => Scope::Keyword,

        'this' => Scope::VariableThis,
    ];

    /**
     * Standard library type names that C exposes as typedefs.
     */
    private const array C_SUPPORT_TYPES = ['char8_t', 'char16_t', 'char32_t', 'wchar_t'];

    /**
     * Return the scope of a reserved keyword, or null for any other word.
     */
    public function keywordScope(string $word): ?Scope
    {
        return match ($this) {
            self::C => self::C_KEYWORDS[$word] ?? self::SHARED_KEYWORDS[$word] ?? null,
            self::Cpp => self::CPP_KEYWORDS[$word] ?? self::SHARED_KEYWORDS[$word] ?? null,
        };
    }

    public function isKeyword(string $word): bool
    {
        return null !== $this->keywordScope($word);
    }

    /**
     * Whether a word names a standard library type for this dialect only.
     */
    public function isDialectSupportType(string $word): bool
    {
        return self::C === $this && in_array($word, self::C_SUPPORT_TYPES, true);
    }

    /**
     * Raw string literals, user-defined literal suffixes, templates,
     * namespaces and the contextual keywords `final`, `override`, `import`
     * and `module` exist only in C++.
     */
    public function isCpp(): bool
    {
        return self::Cpp === $this;
    }
}
