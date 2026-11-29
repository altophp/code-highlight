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

namespace Alto\Code\Highlight\Language\Php;

use Alto\Code\Highlight\Scope;

/**
 * Finds the tokens that name a type in a PHP token stream.
 *
 * Type positions are parameter, return, property, and class constant types, catch clauses,
 * instanceof targets, extends and implements lists, and enum backing types. Builtin types get
 * the `type.builtin` scope, class names the `type.reference` scope.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class PhpTypeScanner
{
    private const array TRIVIA_IDS = [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT];

    private const array TYPE_NAME_IDS = [
        T_STRING,
        T_NAME_QUALIFIED,
        T_NAME_FULLY_QUALIFIED,
        T_NAME_RELATIVE,
        T_ARRAY,
        T_CALLABLE,
        T_STATIC,
    ];

    /**
     * Builtin type names, compared in lowercase.
     */
    private const array BUILTIN_TYPES = [
        'array', 'bool', 'callable', 'false', 'float', 'int', 'iterable', 'mixed', 'never',
        'null', 'object', 'parent', 'self', 'static', 'string', 'true', 'void',
    ];

    /**
     * Modifiers before a property, a class constant, or a promoted constructor parameter.
     */
    private const array MODIFIER_IDS = [
        T_PUBLIC, T_PROTECTED, T_PRIVATE, T_PUBLIC_SET, T_PROTECTED_SET, T_PRIVATE_SET,
        T_STATIC, T_READONLY, T_VAR, T_FINAL, T_ABSTRACT,
    ];

    private const array CLASS_LIKE_IDS = [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM];

    private const array OPENING_BRACKETS = ['(', '[', '{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES, T_ATTRIBUTE];

    private const array CLOSING_BRACKETS = [')', ']', '}'];

    /**
     * @var list<\PhpToken>
     */
    private array $tokens = [];

    /**
     * Indexes of the tokens that are neither whitespace nor comments.
     *
     * @var list<int>
     */
    private array $code = [];

    /**
     * @var array<int, Scope>
     */
    private array $scopes = [];

    /**
     * @param list<\PhpToken> $tokens
     *
     * @return array<int, Scope> Type scope of each type name, by index in $tokens
     */
    public function scan(array $tokens): array
    {
        $this->tokens = $tokens;
        $this->code = [];
        $this->scopes = [];

        foreach ($tokens as $index => $token) {
            if (!$token->is(self::TRIVIA_IDS)) {
                $this->code[] = $index;
            }
        }

        // One entry per open brace: true when it opens a class-like body.
        $braces = [];
        $classBodyPending = false;

        foreach (array_keys($this->code) as $position) {
            if ($this->is($position, self::CLASS_LIKE_IDS) && !$this->is($position - 1, T_DOUBLE_COLON)) {
                $classBodyPending = true;
                if ($this->is($position, T_ENUM) && $this->is($position + 2, ':')) {
                    $this->markType($position + 3);
                }
            } elseif ($this->is($position, ['{', T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) {
                $braces[] = $classBodyPending && $this->is($position, '{');
                $classBodyPending = false;
            } elseif ($this->is($position, '}')) {
                array_pop($braces);
            } elseif ($this->is($position, [T_FUNCTION, T_FN])) {
                $this->scanFunction($position);
            } elseif ($this->is($position, T_CATCH) && $this->is($position + 1, '(')) {
                $this->markType($position + 2);
            } elseif ($this->is($position, T_INSTANCEOF) && $this->is($position + 1, self::TYPE_NAME_IDS)) {
                $this->mark([$position + 1]);
            } elseif ($this->is($position, [T_EXTENDS, T_IMPLEMENTS])) {
                $this->markNameList($position + 1);
            } elseif (true === end($braces)) {
                $this->scanClassMember($position);
            }
        }

        $scopes = $this->scopes;
        $this->tokens = [];
        $this->code = [];
        $this->scopes = [];

        return $scopes;
    }

    /**
     * Mark the parameter types and the return type of a function, closure, or arrow function.
     */
    private function scanFunction(int $position): void
    {
        $position = $this->skip($position + 1, ['&']);
        if (!$this->is($position, '(')) {
            // Function name, which may be a reserved word used as a method name.
            ++$position;
        }

        if (!$this->is($position, '(')) {
            return;
        }

        $position = $this->scanParameters($position);

        if ($this->is($position + 1, T_USE) && $this->is($position + 2, '(')) {
            $position = $this->skipToClosingBracket($position + 3);
        }

        if ($this->is($position + 1, ':')) {
            $this->markType($position + 2);
        }
    }

    /**
     * Mark the parameter types of a parameter list.
     *
     * @return int Position of the closing parenthesis
     */
    private function scanParameters(int $open): int
    {
        $position = $open + 1;

        while ($position < count($this->code)) {
            $position = $this->skipAttributes($position);
            $position = $this->markType($this->skip($position, self::MODIFIER_IDS));

            // Skip the parameter name and its default value.
            $position = $this->skipToClosingBracket($position, [',']);
            if (!$this->is($position, ',')) {
                break;
            }

            ++$position;
        }

        return $position;
    }

    /**
     * Mark the type of a property or a typed class constant declared at this position.
     */
    private function scanClassMember(int $position): void
    {
        if ($this->is($position, T_CONST)) {
            $types = [];
            $end = $this->scanType($position + 1, $types);
            if ($end > $position + 1 && $this->is($end, T_STRING) && $this->is($end + 1, '=')) {
                $this->mark($types);
            }

            return;
        }

        if (!$this->is($position, self::MODIFIER_IDS)) {
            return;
        }

        $start = $this->skip($position, self::MODIFIER_IDS);
        $types = [];
        if ($this->is($this->scanType($start, $types), T_VARIABLE)) {
            $this->mark($types);
        }
    }

    /**
     * Mark a comma-separated list of class names.
     */
    private function markNameList(int $position): void
    {
        while ($this->is($position, self::TYPE_NAME_IDS)) {
            $this->mark([$position]);
            if (!$this->is($position + 1, ',')) {
                return;
            }

            $position += 2;
        }
    }

    /**
     * Mark the type that starts at this position, if any.
     *
     * @return int Position after the type
     */
    private function markType(int $position): int
    {
        $types = [];
        $end = $this->scanType($position, $types);
        $this->mark($types);

        return $end;
    }

    /**
     * Read a type: a name, a nullable name, or a union or intersection of names and groups.
     *
     * @param list<int> $types Positions of the type names read so far
     *
     * @return int Position after the type, or $position when no type starts there
     */
    private function scanType(int $position, array &$types): int
    {
        $found = [];
        $current = $this->skip($position, ['?']);

        while (true) {
            if ($this->is($current, '(')) {
                $end = $this->scanType($current + 1, $found);
                if ($end === $current + 1 || !$this->is($end, ')')) {
                    return $position;
                }

                $current = $end + 1;
            } elseif ($this->is($current, self::TYPE_NAME_IDS)) {
                $found[] = $current;
                ++$current;
            } else {
                return $position;
            }

            $next = $current + 1;
            if (
                !$this->is($current, ['|', T_AMPERSAND_NOT_FOLLOWED_BY_VAR_OR_VARARG])
                || !$this->is($next, ['(', ...self::TYPE_NAME_IDS])
            ) {
                break;
            }

            $current = $next;
        }

        array_push($types, ...$found);

        return $current;
    }

    /**
     * @param list<int> $positions
     */
    private function mark(array $positions): void
    {
        foreach ($positions as $position) {
            $index = $this->code[$position];
            $name = strtolower($this->tokens[$index]->text);

            $this->scopes[$index] = in_array($name, self::BUILTIN_TYPES, true)
                ? Scope::BuiltInType
                : Scope::TypeReference;
        }
    }

    private function skipAttributes(int $position): int
    {
        while ($this->is($position, T_ATTRIBUTE)) {
            $position = $this->skipToClosingBracket($position + 1) + 1;
        }

        return $position;
    }

    /**
     * Move to the closing bracket of the current nesting level, or to one of the given separators
     * found at that level.
     *
     * @param list<string> $separators
     */
    private function skipToClosingBracket(int $position, array $separators = []): int
    {
        $depth = 0;

        for ($count = count($this->code); $position < $count; ++$position) {
            if ($this->is($position, self::OPENING_BRACKETS)) {
                ++$depth;
            } elseif ($this->is($position, self::CLOSING_BRACKETS)) {
                if (0 === $depth) {
                    return $position;
                }

                --$depth;
            } elseif (0 === $depth && $this->is($position, $separators)) {
                return $position;
            }
        }

        return $position;
    }

    /**
     * @param list<int|string> $kinds
     */
    private function skip(int $position, array $kinds): int
    {
        while ($this->is($position, $kinds)) {
            ++$position;
        }

        return $position;
    }

    /**
     * @param int|string|list<int|string> $kind Token id, token text, or a list of both
     */
    private function is(int $position, int|string|array $kind): bool
    {
        $index = $this->code[$position] ?? null;

        return null !== $index && $this->tokens[$index]->is($kind);
    }
}
