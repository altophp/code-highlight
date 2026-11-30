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

namespace Alto\Code\Highlight\Language;

use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;

/**
 * Makefile language parser.
 *
 * Handles GNU Make syntax: rules (targets, prerequisites, order-only and
 * static pattern rules), every assignment operator, define blocks,
 * directives, conditionals, variable references, built-in functions,
 * and recipes, which are tokenized as shell commands.
 *
 * Text without a specific meaning (file names, words of a value, command
 * arguments) uses Scope::MarkupText; Scope::Whitespace only covers blanks.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class MakefileLanguage implements LanguageInterface
{
    private const array DIRECTIVES = [
        'include', 'sinclude', '-include', 'ifdef', 'ifndef', 'ifeq', 'ifneq',
        'else', 'endif', 'define', 'endef', 'undefine', 'export', 'unexport',
        'override', 'private', 'vpath',
    ];

    private const array CONDITIONALS = ['ifeq', 'ifneq', 'ifdef', 'ifndef'];

    private const array MODIFIERS = ['export', 'unexport', 'override', 'private'];

    private const array FUNCTIONS = [
        'abspath', 'addprefix', 'addsuffix', 'and', 'basename', 'call', 'dir',
        'error', 'eval', 'file', 'filter', 'filter-out', 'findstring', 'firstword',
        'flavor', 'foreach', 'guile', 'if', 'info', 'intcmp', 'join', 'lastword',
        'let', 'notdir', 'or', 'origin', 'patsubst', 'realpath', 'shell', 'sort',
        'strip', 'subst', 'suffix', 'value', 'warning', 'wildcard', 'word',
        'wordlist', 'words',
    ];

    private const array SPECIAL_TARGETS = [
        '.DEFAULT', '.DELETE_ON_ERROR', '.EXPORT_ALL_VARIABLES', '.IGNORE',
        '.INTERMEDIATE', '.LOW_RESOLUTION_TIME', '.NOTINTERMEDIATE', '.NOTPARALLEL',
        '.ONESHELL', '.PHONY', '.POSIX', '.PRECIOUS', '.SECONDARY',
        '.SECONDEXPANSION', '.SILENT', '.SUFFIXES', '.WAIT',
    ];

    private const array SHELL_KEYWORDS = [
        'if', 'then', 'else', 'elif', 'fi', 'for', 'while', 'until', 'do', 'done',
        'case', 'esac', '!', '{', '}',
    ];

    private const string BLANKS = " \t\f\v";

    private string $code = '';

    private int $pos = 0;

    private int $length = 0;

    /**
     * @var list<ParsedToken>
     */
    private array $tokens = [];

    private bool $ruleContext = false;

    private int $defineDepth = 0;

    public function getIdentifier(): string
    {
        return 'makefile';
    }

    public function parse(string $code): ParsedStream
    {
        $this->code = $code;
        $this->pos = 0;
        $this->length = strlen($code);
        $this->tokens = [];
        $this->ruleContext = false;
        $this->defineDepth = 0;

        while ($this->pos < $this->length) {
            if ($this->defineDepth > 0) {
                $this->parseDefineBodyLine();
            } elseif ("\t" === $this->code[$this->pos] && ($this->ruleContext || !$this->tabLineIsStatement())) {
                $this->emit("\t", Scope::Whitespace);
                ++$this->pos;
                $this->parseRecipe();
            } else {
                $this->parseStatement();
            }

            $newline = $this->newlineLength($this->pos);
            $this->emit(substr($this->code, $this->pos, $newline), Scope::Whitespace);
            $this->pos += $newline;
        }

        $tokens = $this->tokens;
        $this->tokens = [];
        $this->code = '';

        return new ParsedStream($tokens);
    }

    /**
     * Parse a line that is not a recipe: rule, assignment, directive or comment.
     */
    private function parseStatement(): void
    {
        $this->consumeBlanks();

        $directive = $this->directiveAt($this->pos);
        if (null !== $directive) {
            $this->parseDirective($directive);

            return;
        }

        $separator = $this->findSeparator($this->pos, false);
        if (null === $separator) {
            $this->scanMakeText(Scope::MarkupText, numbers: true);

            return;
        }

        [$kind, $start, $length] = $separator;
        if ('assign' === $kind) {
            $this->parseAssignment($start, $length);
            $this->ruleContext = false;

            return;
        }

        $this->parseRule($start, $length);
    }

    /**
     * Parse "NAME op value", the operator starting at $opStart.
     */
    private function parseAssignment(int $opStart, int $opLength): void
    {
        $this->scanMakeText(Scope::Variable, end: $opStart);
        $this->emit(substr($this->code, $opStart, $opLength), Scope::Operator);
        $this->pos = $opStart + $opLength;
        $this->scanMakeText(Scope::MarkupText, strings: true, numbers: true);
    }

    /**
     * Parse "targets: prerequisites", the colon ("::" or "&:" included) starting at $colonStart.
     */
    private function parseRule(int $colonStart, int $colonLength): void
    {
        $this->scanMakeText(Scope::FunctionDefinition, end: $colonStart);
        $this->emit(substr($this->code, $colonStart, $colonLength), Scope::Punctuation);
        $this->pos = $colonStart + $colonLength;

        $assignment = $this->findSeparator($this->pos, true);
        if (null !== $assignment) {
            // Target-specific variable: "target: [override] NAME op value"
            $this->ruleContext = false;
            $this->consumeBlanks();
            while (null !== ($modifier = $this->directiveAt($this->pos)) && in_array($modifier, self::MODIFIERS, true)) {
                $this->emit($modifier, Scope::Keyword);
                $this->pos += strlen($modifier);
                $this->consumeBlanks();
            }
            $this->parseAssignment($assignment[1], $assignment[2]);

            return;
        }

        $this->ruleContext = true;
        while ('' !== ($stop = $this->scanMakeText(Scope::MarkupText, '|:;'))) {
            ++$this->pos;
            if (';' === $stop) {
                $this->emit(';', Scope::Punctuation);
                $this->parseRecipe();

                return;
            }

            $this->emit($stop, '|' === $stop ? Scope::Operator : Scope::Punctuation);
        }
    }

    private function parseDirective(string $directive): void
    {
        $this->emit($directive, Scope::Keyword);
        $this->pos += strlen($directive);

        switch ($directive) {
            case 'ifdef':
            case 'ifndef':
                $this->scanMakeText(Scope::Variable);
                break;

            case 'ifeq':
            case 'ifneq':
                $this->consumeBlanks();
                if ('(' === $this->char($this->pos)) {
                    $this->emit('(', Scope::Punctuation);
                    ++$this->pos;
                    $this->parseArguments('(', ')', '');
                }
                $this->scanMakeText(Scope::MarkupText, strings: true, numbers: true);
                break;

            case 'else':
                $this->consumeBlanks();
                $next = $this->directiveAt($this->pos);
                if (null !== $next && in_array($next, self::CONDITIONALS, true)) {
                    $this->parseDirective($next);
                } else {
                    $this->scanMakeText(Scope::MarkupText);
                }
                break;

            case 'define':
                $this->ruleContext = false;
                $this->defineDepth = 1;
                $this->consumeBlanks();
                $this->parseAssignmentOrNames();
                break;

            case 'export':
            case 'unexport':
            case 'override':
            case 'private':
                $this->ruleContext = false;
                $this->consumeBlanks();
                $next = $this->directiveAt($this->pos);
                if (null !== $next && in_array($next, [...self::MODIFIERS, 'define', 'undefine'], true)) {
                    $this->parseDirective($next);
                } else {
                    $this->parseAssignmentOrNames();
                }
                break;

            case 'undefine':
                $this->ruleContext = false;
                $this->scanMakeText(Scope::Variable);
                break;

            case 'endif':
            case 'endef':
                $this->scanMakeText(Scope::MarkupText);
                break;

            default:
                // include, -include, sinclude, vpath
                $this->ruleContext = false;
                $this->scanMakeText(Scope::MarkupText);
        }
    }

    /**
     * Parse "NAME op value" after a modifier or define, or a list of variable names ("export CC CFLAGS").
     */
    private function parseAssignmentOrNames(): void
    {
        $assignment = $this->findSeparator($this->pos, false);
        if (null !== $assignment && 'assign' === $assignment[0]) {
            $this->parseAssignment($assignment[1], $assignment[2]);
        } else {
            $this->scanMakeText(Scope::Variable);
        }
    }

    /**
     * Parse one line of a define body: raw text with references, until the matching endef.
     */
    private function parseDefineBodyLine(): void
    {
        if (1 === preg_match('/\G([ \t]*)endef(?=[ \t#\r\n]|\z)/', $this->code, $match, 0, $this->pos)) {
            if (0 === --$this->defineDepth) {
                $this->emit($match[1], Scope::Whitespace);
                $this->pos += strlen($match[1]);
                $this->parseDirective('endef');

                return;
            }
        } elseif (1 === preg_match('/\G[ \t]*(?:(?:export|override|private)[ \t]+)*define(?=[ \t\r\n]|\z)/', $this->code, $match, 0, $this->pos)) {
            ++$this->defineDepth;
        }

        while (!$this->atLineEnd()) {
            $char = $this->code[$this->pos];
            if (str_contains(self::BLANKS, $char)) {
                $this->consumeBlanks();
            } elseif ('$' === $char) {
                $this->parseDollar();
            } else {
                $this->emit($this->readRun('$'), Scope::MarkupText);
            }
        }
    }

    /**
     * Parse a recipe: the shell command after a tab, or after ";" in a rule line.
     */
    private function parseRecipe(): void
    {
        $command = true;
        $commandWord = false;
        $loopVariable = false;
        $expectIn = false;
        // Inside the value of a "NAME=value" word, quotes and references do not start a command
        $assignmentValue = false;

        $this->consumeBlanks();
        $prefix = strspn($this->code, '@-+', $this->pos);
        $this->emit(substr($this->code, $this->pos, $prefix), Scope::Operator);
        $this->pos += $prefix;

        while (!$this->atLineEnd()) {
            $char = $this->code[$this->pos];

            if ($this->atContinuation() || str_contains(self::BLANKS, $char)) {
                if ($this->atContinuation()) {
                    $this->emitContinuation();
                } else {
                    $this->consumeBlanks();
                }
                if ($commandWord) {
                    $command = $commandWord = false;
                }
                $assignmentValue = false;

                continue;
            }

            if ('#' === $char && str_contains(" \t\n;|&()@", $this->char($this->pos - 1))) {
                $end = strcspn($this->code, "\r\n", $this->pos);
                $this->emit(substr($this->code, $this->pos, $end), Scope::Comment);
                $this->pos += $end;

                continue;
            }

            if ('"' === $char || "'" === $char || '`' === $char) {
                $this->parseQuoted(false);
                $commandWord = $commandWord || ($command && !$assignmentValue);

                continue;
            }

            if ('$$(' === substr($this->code, $this->pos, 3)) {
                $this->emit('$$(', Scope::Punctuation);
                $this->pos += 3;
                $command = true;
                $commandWord = false;

                continue;
            }

            if ('$' === $char) {
                $this->parseDollar();
                $commandWord = $commandWord || ($command && !$assignmentValue);

                continue;
            }

            if (1 === preg_match('/\G(?:&&|\|\||[;|&()])/', $this->code, $match, 0, $this->pos)) {
                $this->emit($match[0], in_array($match[0], [';', '(', ')'], true) ? Scope::Punctuation : Scope::Operator);
                $this->pos += strlen($match[0]);
                $command = ')' !== $match[0];
                $commandWord = $assignmentValue = false;

                continue;
            }

            if ('<' === $char || '>' === $char) {
                $redirect = strspn($this->code, '<>&', $this->pos);
                $this->emit(substr($this->code, $this->pos, $redirect), Scope::Operator);
                $this->pos += $redirect;
                if ($commandWord) {
                    $command = $commandWord = false;
                }

                continue;
            }

            $word = $this->readRun(";&|<>()\"'`\$", true);

            if (!$commandWord && 1 === preg_match('/^([A-Za-z_]\w*)=(.*)$/s', $word, $assignment)) {
                // Environment assignment: "NAME=value"
                $this->emit($assignment[1], Scope::Variable);
                $this->emit('=', Scope::Operator);
                $this->emitWord($assignment[2], Scope::MarkupText, true);
                $assignmentValue = true;
            } elseif ($commandWord) {
                $this->emit($word, Scope::FunctionCall);
            } elseif ($command && in_array($word, self::SHELL_KEYWORDS, true)) {
                $this->emit($word, Scope::Keyword);
                $command = !in_array($word, ['for', 'case', 'fi', 'done', 'esac', '}'], true);
                $loopVariable = 'for' === $word;
                $expectIn = 'for' === $word || 'case' === $word;
            } elseif ($command) {
                $this->emit($word, Scope::FunctionCall);
                $commandWord = true;
            } elseif ($loopVariable) {
                $this->emit($word, Scope::Variable);
                $loopVariable = false;
            } elseif ($expectIn && 'in' === $word) {
                $this->emit($word, Scope::Keyword);
                $expectIn = false;
            } else {
                $this->emitWord($word, Scope::MarkupText, true);
            }
        }
    }

    /**
     * Tokenize make text up to the end of the logical line, the $end offset, or one of the $stops characters.
     *
     * Words get $wordScope; references, comments, strings, blanks and line continuations get their own scopes.
     *
     * @return string The stop character reached (not consumed), or '' otherwise
     */
    private function scanMakeText(
        Scope $wordScope,
        string $stops = '',
        bool $strings = false,
        bool $numbers = false,
        int $end = PHP_INT_MAX,
    ): string {
        while ($this->pos < $end && !$this->atLineEnd()) {
            $char = $this->code[$this->pos];

            if ($this->atContinuation()) {
                $this->emitContinuation();
            } elseif (str_contains(self::BLANKS, $char)) {
                $this->consumeBlanks();
            } elseif ('#' === $char) {
                $this->emitMakeComment();
            } elseif (str_contains($stops, $char)) {
                return $char;
            } elseif ('$' === $char) {
                $this->parseDollar();
            } elseif ($strings && ('"' === $char || "'" === $char)) {
                $this->parseQuoted(true);
            } else {
                $word = $this->readRun('#$' . $stops . ($strings ? '"\'' : ''), false, $end);
                $this->emitWord($word, $wordScope, $numbers);
            }
        }

        return '';
    }

    /**
     * Parse the arguments of a function call or of an "ifeq (a,b)" condition, up to the closing delimiter.
     *
     * @param string $function The function name, or '' for a condition
     */
    private function parseArguments(string $open, string $close, string $function): void
    {
        $depth = 0;
        $argument = 0;

        while (!$this->atLineEnd()) {
            $char = $this->code[$this->pos];

            if ($this->atContinuation()) {
                $this->emitContinuation();
            } elseif (str_contains(self::BLANKS, $char)) {
                $this->consumeBlanks();
            } elseif ('#' === $char && '' === $function) {
                $this->emitMakeComment();
            } elseif ('$' === $char) {
                $this->parseDollar();
            } elseif ($char === $close && 0 === $depth) {
                $this->emit($close, Scope::Punctuation);
                ++$this->pos;

                return;
            } elseif (',' === $char && 0 === $depth) {
                $this->emit(',', Scope::Punctuation);
                ++$this->pos;
                ++$argument;
            } elseif ($char === $open || $char === $close) {
                $depth += $char === $open ? 1 : -1;
                $this->emit($char, Scope::MarkupText);
                ++$this->pos;
            } else {
                $word = $this->readRun(',$' . ('' === $function ? '#' : '') . $open . $close);
                if (0 === $argument && 'call' === $function) {
                    $this->emit($word, Scope::FunctionCall);
                } elseif ((0 === $argument && in_array($function, ['foreach', 'let'], true)) || in_array($function, ['origin', 'flavor', 'value'], true)) {
                    $this->emit($word, Scope::Variable);
                } else {
                    $this->emitWord($word, Scope::MarkupText, true);
                }
            }
        }
    }

    /**
     * Parse what starts with "$": a reference, an automatic variable or an escaped dollar.
     */
    private function parseDollar(): void
    {
        $next = $this->char($this->pos + 1);

        if ('(' === $next || '{' === $next) {
            $this->parseReference();

            return;
        }

        $length = $this->dollarLength($this->pos);
        $this->emit(substr($this->code, $this->pos, $length), 1 === $length ? Scope::MarkupText : Scope::Variable);
        $this->pos += $length;
    }

    /**
     * Length of the token that starts with the "$" at $at, when it does not open a reference.
     *
     * "$$" is a literal dollar, usually a shell variable ($$name, $${name}, $$1, $$$$); "$@", "$<"
     * and other one-character names are automatic or short variables; a lone "$" is plain text.
     */
    private function dollarLength(int $at): int
    {
        $next = $this->char($at + 1);
        if ('$' === $next) {
            return 1 === preg_match('/\G\$\$(?:\$\$|\{[^}\r\n]*\}?|[A-Za-z_]\w*|[@<^+?*%!#\d-])?/', $this->code, $match, 0, $at) ? strlen($match[0]) : 2;
        }

        return '' === $next || str_contains(self::BLANKS . "\r\n\\", $next) ? 1 : 2;
    }

    /**
     * Parse a $(...) or ${...} reference.
     *
     * A plain reference such as $(CC) is one Variable token. Function calls,
     * substitution references and computed names are split into delimiters,
     * function name and arguments.
     */
    private function parseReference(): void
    {
        $open = $this->code[$this->pos + 1];
        $close = '(' === $open ? ')' : '}';
        $nameStart = $this->pos + 2;
        $nameLength = strcspn($this->code, " \t\f\v\r\n:=\$(){},\\", $nameStart);
        $after = $nameStart + $nameLength;

        if ($this->char($after) === $close) {
            $this->emit(substr($this->code, $this->pos, $after + 1 - $this->pos), Scope::Variable);
            $this->pos = $after + 1;

            return;
        }

        $this->emit('$' . $open, Scope::Punctuation);
        $this->pos = $nameStart;
        $name = substr($this->code, $nameStart, $nameLength);

        if (in_array($name, self::FUNCTIONS, true) && (str_contains(self::BLANKS, $this->char($after)) || $this->atContinuation($after))) {
            $this->emit($name, Scope::FunctionBuiltin);
            $this->pos = $after;
            $this->parseArguments($open, $close, $name);

            return;
        }

        // Substitution reference $(VAR:a=b) or computed name $($(X)_FLAGS)
        $substitution = false;
        $depth = 0;
        while (!$this->atLineEnd()) {
            $char = $this->code[$this->pos];

            if ($this->atContinuation()) {
                $this->emitContinuation();
            } elseif (str_contains(self::BLANKS, $char)) {
                $this->consumeBlanks();
            } elseif ('$' === $char) {
                $this->parseDollar();
            } elseif ($char === $close && 0 === $depth) {
                $this->emit($close, Scope::Punctuation);
                ++$this->pos;

                return;
            } elseif (':' === $char && !$substitution) {
                $this->emit(':', Scope::Punctuation);
                ++$this->pos;
                $substitution = true;
            } elseif ('=' === $char && $substitution) {
                $this->emit('=', Scope::Operator);
                ++$this->pos;
            } else {
                if ($char === $open || $char === $close) {
                    $depth += $char === $open ? 1 : -1;
                    $word = $char;
                    ++$this->pos;
                } else {
                    $word = $this->readRun('$' . $open . $close . ($substitution ? '=' : ':'));
                }
                $this->emit($word, $substitution ? Scope::MarkupText : Scope::Variable);
            }
        }
    }

    /**
     * Parse a quoted string; make references inside it are emitted separately.
     *
     * @param bool $makeLevel Whether "#" starts a make comment (outside recipes)
     */
    private function parseQuoted(bool $makeLevel): void
    {
        $quote = $this->code[$this->pos];
        $segment = $this->pos;
        ++$this->pos;

        while ($this->pos < $this->length) {
            $char = $this->code[$this->pos];

            if ($char === $quote) {
                ++$this->pos;
                break;
            }

            if ('\\' === $char) {
                $newline = $this->newlineLength($this->pos + 1);
                $escapes = "'" !== $quote && !in_array($this->char($this->pos + 1), ['', '$'], true);
                $this->pos += $newline > 0 ? 1 + $newline : ($escapes ? 2 : 1);

                continue;
            }

            if ($this->atLineEnd() || ($makeLevel && '#' === $char)) {
                break;
            }

            if ('$' === $char) {
                $this->emit(substr($this->code, $segment, $this->pos - $segment), Scope::String);
                $this->parseDollar();
                $segment = $this->pos;

                continue;
            }

            ++$this->pos;
        }

        $this->emit(substr($this->code, $segment, $this->pos - $segment), Scope::String);
    }

    /**
     * Find the first assignment operator or rule colon outside references.
     *
     * @param bool $prerequisites Only look for an assignment (target-specific variable), before any ";"
     *
     * @return array{string, int, int}|null Kind ("assign" or "rule"), offset and length of the separator
     */
    private function findSeparator(int $from, bool $prerequisites): ?array
    {
        $closers = [];
        // Characters before this offset belong to a "$" token and cannot start an operator such as "?=" or "&:"
        $dollarEnd = $from;

        for ($i = $from; $i < $this->length; ++$i) {
            $char = $this->code[$i];

            if ('\\' === $char) {
                $skip = $this->newlineLength($i + 1);
                $i += 0 === $skip && '#' === $this->char($i + 1) ? 1 : $skip;

                continue;
            }

            if ($this->newlineLength($i) > 0) {
                return null;
            }

            if ('$' === $char) {
                $next = $this->char($i + 1);
                if ('(' === $next || '{' === $next) {
                    $closers[] = '(' === $next ? ')' : '}';
                    ++$i;
                } else {
                    $i += $this->dollarLength($i) - 1;
                    $dollarEnd = $i + 1;
                }

                continue;
            }

            if ([] !== $closers) {
                $top = $closers[count($closers) - 1];
                if ($char === $top) {
                    array_pop($closers);
                } elseif (('(' === $char && ')' === $top) || ('{' === $char && '}' === $top)) {
                    $closers[] = $top;
                }

                continue;
            }

            if ('#' === $char || ($prerequisites && ';' === $char)) {
                return null;
            }

            if ('=' === $char) {
                $start = $i > $dollarEnd && str_contains('?+!', $this->code[$i - 1]) ? $i - 1 : $i;

                return ['assign', $start, $i + 1 - $start];
            }

            if (':' === $char) {
                $colons = strspn($this->code, ':', $i);
                if ('=' === $this->char($i + $colons)) {
                    return ['assign', $i, $colons + 1];
                }
                if (!$prerequisites) {
                    $start = $i > $dollarEnd && '&' === $this->code[$i - 1] ? $i - 1 : $i;

                    return ['rule', $start, $i + min($colons, 2) - $start];
                }
                $i += $colons - 1;
            }
        }

        return null;
    }

    /**
     * Return the directive starting at $at, unless the word is used as a variable or a target.
     */
    private function directiveAt(int $at): ?string
    {
        if (1 !== preg_match('/\G-?[a-z]+/', $this->code, $match, 0, $at) || !in_array($match[0], self::DIRECTIVES, true)) {
            return null;
        }

        $directive = $match[0];
        $after = $at + strlen($directive);
        $next = $this->char($after);
        if (in_array($next, ['(', '"', "'"], true) && in_array($directive, ['ifeq', 'ifneq'], true)) {
            return $directive;
        }

        if ('' === $next || '#' === $next || $this->newlineLength($after) > 0) {
            return $directive;
        }

        if (!str_contains(self::BLANKS, $next)) {
            return null;
        }

        // "export = 1" and "vpath: x" use the word as a variable or a target
        $rest = substr($this->code, $after + strspn($this->code, self::BLANKS, $after), 2);
        if ('' !== $rest && (str_contains('=:', $rest[0]) || in_array($rest, ['+=', '?=', '!='], true))) {
            return null;
        }

        return $directive;
    }

    /**
     * Whether a tab-indented line outside a rule is a make statement rather than a recipe.
     */
    private function tabLineIsStatement(): bool
    {
        $at = $this->pos + strspn($this->code, self::BLANKS, $this->pos);
        if (null !== $this->directiveAt($at)) {
            return true;
        }

        $separator = $this->findSeparator($at, false);
        if (null === $separator || 'assign' !== $separator[0]) {
            return false;
        }

        $name = rtrim(substr($this->code, $at, $separator[1] - $at));

        return '' !== $name && strcspn($name, self::BLANKS) === strlen($name);
    }

    /**
     * Read a run of characters up to a blank, a line end, a continuation or one of $stops.
     *
     * Always consumes at least one character.
     *
     * @param bool $shellEscapes Whether a backslash escapes any next character (recipes) or only "#"
     */
    private function readRun(string $stops, bool $shellEscapes = false, int $end = PHP_INT_MAX): string
    {
        $start = $this->pos;
        $limit = min($end, $this->length);

        $boundaries = self::BLANKS . "\r\n\\" . $stops;

        while ($this->pos < $limit) {
            $this->pos += strcspn($this->code, $boundaries, $this->pos, $limit - $this->pos);
            $char = $this->pos < $limit ? $this->code[$this->pos] : '';

            if ('\\' === $char && !$this->atContinuation()) {
                $next = $this->char($this->pos + 1);
                $this->pos += '#' === $next || ($shellEscapes && '' !== $next && '$' !== $next) ? 2 : 1;
            } elseif ("\r" === $char && 0 === $this->newlineLength($this->pos)) {
                ++$this->pos;
            } else {
                break;
            }
        }

        if ($this->pos === $start) {
            ++$this->pos;
        }

        return substr($this->code, $start, $this->pos - $start);
    }

    private function emitWord(string $word, Scope $scope, bool $numbers): void
    {
        if ($numbers && ctype_digit($word)) {
            $scope = Scope::Number;
        } elseif (Scope::FunctionDefinition === $scope && in_array($word, self::SPECIAL_TARGETS, true)) {
            $scope = Scope::Meta;
        }

        $this->emit($word, $scope);
    }

    /**
     * Emit a make comment, which a trailing backslash continues on the next line.
     */
    private function emitMakeComment(): void
    {
        $start = $this->pos;
        while ($this->pos < $this->length) {
            $this->pos += strcspn($this->code, "\r\n", $this->pos);
            $newline = $this->newlineLength($this->pos);
            if ($this->pos < $this->length && 0 === $newline) {
                // Lone carriage return
                ++$this->pos;
            } elseif (0 !== $newline && '\\' === $this->code[$this->pos - 1]) {
                $this->pos += $newline;
            } else {
                break;
            }
        }

        $this->emit(substr($this->code, $start, $this->pos - $start), Scope::Comment);
    }

    private function emitContinuation(): void
    {
        $newline = $this->newlineLength($this->pos + 1);
        $this->emit('\\', Scope::Punctuation);
        $this->emit(substr($this->code, $this->pos + 1, $newline), Scope::Whitespace);
        $this->pos += 1 + $newline;
    }

    private function consumeBlanks(): void
    {
        $blanks = strspn($this->code, self::BLANKS, $this->pos);
        $this->emit(substr($this->code, $this->pos, $blanks), Scope::Whitespace);
        $this->pos += $blanks;
    }

    private function emit(string $text, Scope $scope): void
    {
        if ('' !== $text) {
            $this->tokens[] = new ParsedToken($text, $scope);
        }
    }

    private function char(int $at): string
    {
        return $at >= 0 && $at < $this->length ? $this->code[$at] : '';
    }

    private function newlineLength(int $at): int
    {
        $char = $this->char($at);
        if ("\n" === $char) {
            return 1;
        }

        return "\r" === $char && "\n" === $this->char($at + 1) ? 2 : 0;
    }

    private function atLineEnd(): bool
    {
        return $this->pos >= $this->length || $this->newlineLength($this->pos) > 0;
    }

    private function atContinuation(?int $at = null): bool
    {
        $at ??= $this->pos;

        return '\\' === $this->char($at) && $this->newlineLength($at + 1) > 0;
    }
}
