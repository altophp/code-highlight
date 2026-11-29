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
 * BashLanguage language parser.
 *
 * Automatically generated from Highlight.js language definition.
 * Generated: 2025-12-20 13:28:55
 * Source: https://github.com/highlightjs/highlight.js
 *
 * MANUAL REVIEW REQUIRED:
 * - Semantic scope assignments may need refinement
 * - Context-aware parsing may need implementation
 * - Test coverage should be verified
 * - Comment syntax should be validated
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class BashLanguage implements LanguageInterface
{
    private const KEYWORDS = [
        'if', 'then', 'else', 'elif', 'fi', 'for', 'select', 'while', 'until', 'do', 'done',
        'case', 'esac', 'function', 'time', 'coproc', 'break', 'continue', 'return', 'export',
        'local', 'declare', 'typeset', 'readonly',
    ];

    /**
     * Keywords whose header takes a word followed by `in`: `for NAME in`, `select NAME in`, `case WORD in`.
     */
    private const IN_HEADERS = ['for', 'select', 'case'];

    /**
     * Bash builtins (`compgen -b` in Bash 5) that are words and not already keywords. External programs
     * such as `ls`, `cat` or `grep` are ordinary command names.
     */
    private const BUILTINS = [
        'alias', 'bg', 'bind', 'builtin', 'caller', 'cd', 'command', 'compgen', 'complete', 'compopt',
        'dirs', 'disown', 'echo', 'enable', 'eval', 'exec', 'exit', 'false', 'fc', 'fg', 'getopts',
        'hash', 'help', 'history', 'jobs', 'kill', 'let', 'logout', 'mapfile', 'popd', 'printf',
        'pushd', 'pwd', 'read', 'readarray', 'set', 'shift', 'shopt', 'source', 'suspend', 'test',
        'times', 'trap', 'true', 'type', 'ulimit', 'umask', 'unalias', 'unset', 'wait',
    ];

    /**
     * Characters that continue a word after its first character: `file.txt`, `/dev/null`, `user@host`.
     */
    private const WORD_CHARS = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789_./,~:@%-';

    public function getIdentifier(): string
    {
        return 'bash';
    }

    public function parse(string $code): ParsedStream
    {
        $tokens = [];
        $position = 0;
        $length = strlen($code);
        // Here-docs opened on the current line: [delimiter, strip leading tabs]. Their bodies start after the newline.
        $hereDocs = [];
        // Inside [ ... ] or [[ ... ]], where -f, -eq and the like are operators.
        $inTest = false;

        while ($position < $length) {
            // Comment (# to end of line)
            if ('#' === $code[$position] && (0 === $position || ctype_space($code[$position - 1]))) {
                $comment = '';
                while ($position < $length && "\n" !== $code[$position]) {
                    $comment .= $code[$position];
                    ++$position;
                }
                $tokens[] = new ParsedToken($comment, Scope::Comment);
                continue;
            }

            // Escaped character outside quotes (\', \", \$), or a line continuation
            if ('\\' === $code[$position]) {
                $this->parseEscape($code, $position, $tokens);
                continue;
            }

            // Double-quoted string, with its expansions
            if ('"' === $code[$position]) {
                $this->tokenizeDoubleQuotedString($code, $position, 1, $tokens);
                continue;
            }

            // Single-quoted string
            if ("'" === $code[$position]) {
                $string = $this->parseSingleQuotedString($code, $position);
                $tokens[] = new ParsedToken($string, Scope::String);
                continue;
            }

            // Here-string (<<<): the word that follows is parsed as usual
            if (0 === substr_compare($code, '<<<', $position, 3)) {
                $tokens[] = new ParsedToken('<<<', Scope::Operator);
                $position += 3;
                continue;
            }

            // Here-doc (<<EOF, <<-EOF): the body is read after the end of the current line
            if (0 === substr_compare($code, '<<', $position, 2)) {
                $hereDoc = $this->parseHereDoc($code, $position, $tokens);
                if (null !== $hereDoc) {
                    $hereDocs[] = $hereDoc;
                }
                continue;
            }

            // Arithmetic expansion $((...)), command substitution $(...), $'...' and $"..." strings, variables
            if ('$' === $code[$position]) {
                $this->parseDollar($code, $position, $tokens);
                continue;
            }

            // Command substitution `...`
            if ('`' === $code[$position]) {
                $this->parseCommandSubstitution($code, $position, $tokens);
                continue;
            }

            // Whitespace, then the bodies of the here-docs opened on the line that just ended
            if (ctype_space($code[$position])) {
                $ws = '';
                while ($position < $length && ctype_space($code[$position])) {
                    $ws .= $code[$position];
                    ++$position;
                    if ([] !== $hereDocs && "\n" === $code[$position - 1]) {
                        break;
                    }
                }
                $tokens[] = new ParsedToken($ws, Scope::Whitespace);
                if (str_contains($ws, "\n")) {
                    $inTest = false;
                }

                if ([] !== $hereDocs && "\n" === $code[$position - 1]) {
                    foreach ($hereDocs as [$delimiter, $stripTabs]) {
                        if ($position < $length) {
                            $this->parseHereDocBody($code, $position, $delimiter, $stripTabs, $tokens);
                        }
                    }
                    $hereDocs = [];
                }
                continue;
            }

            // Words: command names, arguments, keywords, assignment names, numbers
            $word = $this->matchWord($code, $position);
            if (null !== $word) {
                $start = $position;
                $position += strlen($word);
                $tokens[] = new ParsedToken($word, $this->classifyWord($word, $code, $start, $position, $tokens, $inTest));
                continue;
            }

            $char = $code[$position];

            // Arithmetic command ((...))
            if ('(' === $char && '(' === ($code[$position + 1] ?? '')) {
                $this->parseArithmetic($code, $position, $tokens);
                continue;
            }

            // Test brackets: [ ... ] and [[ ... ]] hold test operators such as -f and -eq
            if ('[' === $char && $this->opensTest($code, $position)) {
                $inTest = true;
            } elseif (']' === $char && $position > 0 && ctype_space($code[$position - 1])) {
                $inTest = false;
            }

            // Operators and punctuation
            if (in_array($char, ['=', '+', '-', '*', '/', '%', '&', '|', '!', '<', '>', ';', ':', '?'], true)) {
                $tokens[] = new ParsedToken($char, Scope::Operator);
                ++$position;
                continue;
            }

            // Brackets and parentheses
            if (in_array($char, ['(', ')', '[', ']', '{', '}'], true)) {
                $tokens[] = new ParsedToken($char, Scope::Punctuation);
                ++$position;
                continue;
            }

            // Default: treat as punctuation
            $tokens[] = new ParsedToken($char, Scope::Punctuation);
            ++$position;
        }

        return new ParsedStream($tokens);
    }

    /**
     * Match the word that starts at $position, or return null when no word starts there.
     *
     * A word starts with a letter, `_` or a digit, or with `-`, `.`, `/` or `~` when it
     * holds a letter or a digit (`-la`, `./run.sh`, `/dev/null`, `~/bin`). It goes on with letters,
     * digits and `_./,~:@%-`; an option word (`--prefix=/usr`) also takes `=`.
     */
    private function matchWord(string $code, int $position): ?string
    {
        $first = $code[$position];
        if (!ctype_alnum($first) && '_' !== $first && !str_contains('-./~', $first)) {
            return null;
        }

        $chars = self::WORD_CHARS . ('-' === $first ? '=' : '');
        $word = $first . substr($code, $position + 1, strspn($code, $chars, $position + 1));

        if (ctype_digit($first)) {
            // Digits alone are a number; "2>&1" leaves "2" alone.
            $digits = strspn($word, '0123456789');

            return $digits === strlen($word) || !str_contains(self::WORD_CHARS, $word[$digits]) ? substr($word, 0, $digits) : $word;
        }

        if (!ctype_alpha($first) && '_' !== $first && 1 !== preg_match('/[A-Za-z0-9]/', $word)) {
            return null;
        }

        return $word;
    }

    /**
     * Scope of a word: keyword, builtin, function name, assignment name, test operator, number or plain word.
     *
     * @param list<ParsedToken> $tokens
     */
    private function classifyWord(string $word, string $code, int $start, int $end, array $tokens, bool $inTest): Scope
    {
        if (ctype_digit($word)) {
            return Scope::Number;
        }

        if ($inTest && 1 === preg_match('/^-[A-Za-z]{1,2}$/', $word) && ($end >= strlen($code) || ctype_space($code[$end]))) {
            return Scope::KeywordOperator;
        }

        if ($this->isFunctionName($code, $start, $end, $tokens)) {
            return Scope::FunctionDefinition;
        }

        if (1 !== preg_match('/^[A-Za-z_]\w*$/', $word)) {
            return Scope::MarkupText;
        }

        if (in_array($word, self::KEYWORDS, true) || ('in' === $word && $this->isInHeaderWord($tokens))) {
            return Scope::KeywordControl;
        }

        if (in_array($word, self::BUILTINS, true)) {
            return Scope::FunctionCall;
        }

        if ($this->isAssignmentName($code, $start, $end)) {
            return Scope::Variable;
        }

        // Command names and arguments are plain words.
        return Scope::MarkupText;
    }

    /**
     * Whether the word between $start and $end names a function: `function NAME` or `NAME()` at the start of a command.
     *
     * @param list<ParsedToken> $tokens
     */
    private function isFunctionName(string $code, int $start, int $end, array $tokens): bool
    {
        $index = count($tokens) - 1;
        if ($index >= 0 && Scope::Whitespace === $tokens[$index]->scope) {
            --$index;
        }
        if ($index >= 0 && Scope::KeywordControl === $tokens[$index]->scope && 'function' === $tokens[$index]->text) {
            return true;
        }

        if (1 !== preg_match('/[ \t]*\([ \t]*\)/A', $code, $match, 0, $end)) {
            return false;
        }

        $before = rtrim(substr($code, 0, $start), " \t");

        return '' === $before || str_contains("\n;{}&|", $before[-1]);
    }

    /**
     * Whether the `[` at $position opens a test: `[ ` or `[[ ` at the start of a word.
     */
    private function opensTest(string $code, int $position): bool
    {
        if ($position > 0 && !ctype_space($code[$position - 1]) && !str_contains(';&|(!', $code[$position - 1])) {
            return false;
        }

        $next = $position + ('[' === ($code[$position + 1] ?? '') ? 2 : 1);

        return $next >= strlen($code) || ctype_space($code[$next]);
    }

    /**
     * Whether the tokens so far end with `for|select|case WORD `, making the next `in` a keyword.
     *
     * @param list<ParsedToken> $tokens
     */
    private function isInHeaderWord(array $tokens): bool
    {
        $index = count($tokens) - 1;

        if ($index < 0 || Scope::Whitespace !== $tokens[$index]->scope) {
            return false;
        }
        --$index;

        // The header word may span several adjacent tokens, as in "${prefix}_$i".
        $wordStart = $index;
        while ($index >= 0 && Scope::Whitespace !== $tokens[$index]->scope) {
            --$index;
        }

        if ($index === $wordStart || $index < 0) {
            return false;
        }
        --$index;

        return $index >= 0
            && Scope::KeywordControl === $tokens[$index]->scope
            && in_array($tokens[$index]->text, self::IN_HEADERS, true);
    }

    /**
     * Whether the word between $start and $end is the name of an assignment (`NAME=value`, `NAME+=value`).
     */
    private function isAssignmentName(string $code, int $start, int $end): bool
    {
        if ($start > 0 && !ctype_space($code[$start - 1]) && !str_contains(';&|({', $code[$start - 1])) {
            return false;
        }

        $length = strlen($code);
        if ($end < $length && '+' === $code[$end]) {
            ++$end;
        }

        return $end < $length && '=' === $code[$end];
    }

    /**
     * Tokenize a double-quoted string ("...", or $"..." with an opening of 2): the text is a
     * string, and the expansions it holds ($name, ${...}, $(...), $((...)), `...`) are parsed
     * as they are outside quotes.
     *
     * @param list<ParsedToken> $tokens
     */
    private function tokenizeDoubleQuotedString(string $code, int &$position, int $opening, array &$tokens): void
    {
        $length = strlen($code);
        $segment = $position;
        $position += $opening;

        while ($position < $length) {
            $char = $code[$position];

            if ('"' === $char) {
                ++$position;
                break;
            }

            if ('\\' === $char) {
                // The escaped character never closes the string, even when it is a backslash.
                $position += 2;
                continue;
            }

            $expansion = '`' === $char
                || ('$' === $char && 1 === preg_match('/[({A-Za-z0-9_#@?!$*-]/A', $code, $match, 0, $position + 1));

            if (!$expansion) {
                ++$position;
                continue;
            }

            if ($position > $segment) {
                $tokens[] = new ParsedToken(substr($code, $segment, $position - $segment), Scope::String);
            }
            if ('`' === $char) {
                $this->parseCommandSubstitution($code, $position, $tokens);
            } else {
                $this->parseDollar($code, $position, $tokens);
            }
            $segment = $position;
        }

        $position = min($position, $length);
        if ($position > $segment) {
            $tokens[] = new ParsedToken(substr($code, $segment, $position - $segment), Scope::String);
        }
    }

    /**
     * Parse double-quoted string with variable expansion.
     */
    private function parseDoubleQuotedString(string $code, int &$position): string
    {
        $start = $position;
        $length = strlen($code);
        ++$position; // Skip opening quote

        while ($position < $length) {
            $char = $code[$position];

            if ('"' === $char) {
                ++$position;
                break;
            }

            if ('\\' === $char) {
                // The escaped character never closes the string, even when it is a backslash.
                $position += 2;
                continue;
            }

            if ('$' === $char && '(' === ($code[$position + 1] ?? '')) {
                // $(...) and $((...)) can hold quotes of their own.
                $position = min($this->findClosingParenthesis($code, $position + 2) + 1, $length);
                continue;
            }

            if ('$' === $char && '{' === ($code[$position + 1] ?? '')) {
                $this->parseVariable($code, $position);
                continue;
            }

            if ('`' === $char) {
                $position = $this->findClosingBacktick($code, $position + 1) + 1;
                continue;
            }

            ++$position;
        }

        $position = min($position, $length);

        return substr($code, $start, $position - $start);
    }

    /**
     * Parse single-quoted string (no expansion).
     */
    private function parseSingleQuotedString(string $code, int &$position): string
    {
        $string = "'";
        ++$position; // Skip opening quote

        while ($position < strlen($code)) {
            if ("'" === $code[$position]) {
                $string .= "'";
                ++$position;
                break;
            }

            $string .= $code[$position];
            ++$position;
        }

        return $string;
    }

    /**
     * Parse a here-doc operator and its delimiter word (<<EOF, <<-'EOF', << "EOF").
     *
     * Returns the delimiter, quotes removed, and whether leading tabs are stripped from the
     * body lines (<<-), or null when no delimiter word follows the operator.
     *
     * @param list<ParsedToken> $tokens
     *
     * @return array{string, bool}|null
     */
    private function parseHereDoc(string $code, int &$position, array &$tokens): ?array
    {
        $length = strlen($code);
        $stripTabs = '-' === ($code[$position + 2] ?? '');
        $operator = $stripTabs ? '<<-' : '<<';
        $tokens[] = new ParsedToken($operator, Scope::Operator);
        $position += strlen($operator);

        $spaces = strspn($code, " \t", $position);
        if ($spaces > 0) {
            $tokens[] = new ParsedToken(substr($code, $position, $spaces), Scope::Whitespace);
            $position += $spaces;
        }

        $start = $position;
        while ($position < $length && !ctype_space($code[$position]) && !str_contains(';&|<>()', $code[$position])) {
            $char = $code[$position];
            if ("'" === $char) {
                $this->parseSingleQuotedString($code, $position);
            } elseif ('"' === $char) {
                $this->parseDoubleQuotedString($code, $position);
            } else {
                $position = min($position + ('\\' === $char ? 2 : 1), $length);
            }
        }

        if ($start === $position) {
            return null;
        }

        // The delimiter bounds the here-doc: a keyword, as on github.com. Quotes around it stay strings.
        $word = substr($code, $start, $position - $start);
        if (1 === preg_match('/^([\'"])([^\'"]+)\1$/', $word, $quoted)) {
            $tokens[] = new ParsedToken($quoted[1], Scope::String);
            $tokens[] = new ParsedToken($quoted[2], Scope::Keyword);
            $tokens[] = new ParsedToken($quoted[1], Scope::String);
        } else {
            $tokens[] = new ParsedToken($word, Scope::Keyword);
        }

        return [$this->unquoteHereDocDelimiter($word), $stripTabs];
    }

    /**
     * Read a here-doc body as a string, then the line that holds only the delimiter: its
     * indentation, the delimiter as a keyword, and the line break.
     *
     * @param list<ParsedToken> $tokens
     */
    private function parseHereDocBody(string $code, int &$position, string $delimiter, bool $stripTabs, array &$tokens): void
    {
        $start = $position;
        $length = strlen($code);

        while ($position < $length) {
            $newline = strpos($code, "\n", $position);
            $lineEnd = false === $newline ? $length : $newline;
            $line = substr($code, $position, $lineEnd - $position);
            $indent = $stripTabs ? strspn($line, "\t") : 0;

            if (rtrim(substr($line, $indent), "\r") === $delimiter) {
                if ($position > $start) {
                    $tokens[] = new ParsedToken(substr($code, $start, $position - $start), Scope::String);
                }
                if ($indent > 0) {
                    $tokens[] = new ParsedToken(substr($line, 0, $indent), Scope::Whitespace);
                }
                $tokens[] = new ParsedToken($delimiter, Scope::Keyword);
                $position += $indent + strlen($delimiter);
                $end = false === $newline ? $length : $newline + 1;
                if ($end > $position) {
                    $tokens[] = new ParsedToken(substr($code, $position, $end - $position), Scope::Whitespace);
                }
                $position = $end;

                return;
            }

            $position = false === $newline ? $length : $newline + 1;
        }

        $tokens[] = new ParsedToken(substr($code, $start, $position - $start), Scope::String);
    }

    /**
     * Apply quote removal to a here-doc delimiter word: 'EOF', "EOF", \EOF and E"O"F all give EOF.
     */
    private function unquoteHereDocDelimiter(string $word): string
    {
        $delimiter = '';
        $quote = null;
        $length = strlen($word);

        for ($i = 0; $i < $length; ++$i) {
            $char = $word[$i];

            if (null === $quote && ("'" === $char || '"' === $char)) {
                $quote = $char;
            } elseif ($char === $quote) {
                $quote = null;
            } elseif ('\\' === $char && "'" !== $quote && $i + 1 < $length) {
                $delimiter .= $word[++$i];
            } else {
                $delimiter .= $char;
            }
        }

        return $delimiter;
    }

    /**
     * Parse variable reference ($var, $1, $?, ${var}, ${var:-${default}}).
     */
    private function parseVariable(string $code, int &$position): string
    {
        $start = $position;
        $length = strlen($code);
        ++$position; // Skip $

        if ($position < $length && '{' === $code[$position]) {
            $depth = 0;

            while ($position < $length) {
                $char = $code[$position];

                if ('\\' === $char) {
                    $position += 2;
                    continue;
                }

                if ('"' === $char) {
                    $this->parseDoubleQuotedString($code, $position);
                    continue;
                }

                if ('{' === $char) {
                    ++$depth;
                } elseif ('}' === $char && 0 === --$depth) {
                    ++$position;
                    break;
                }

                ++$position;
            }
        } elseif (1 === preg_match('/[A-Za-z_]\w*|[0-9#@?!$*-]/A', $code, $match, 0, $position)) {
            // A name, or a single positional or special parameter: "$10" is "$1" followed by "0".
            $position += strlen($match[0]);
        }

        $position = min($position, $length);

        return substr($code, $start, $position - $start);
    }

    /**
     * Parse an expansion or a string that starts with $.
     *
     * @param list<ParsedToken> $tokens
     */
    private function parseDollar(string $code, int &$position, array &$tokens): void
    {
        $next = $code[$position + 1] ?? '';

        if ('(' === $next && '(' === ($code[$position + 2] ?? '')) {
            $this->parseArithmetic($code, $position, $tokens);
        } elseif ('(' === $next) {
            $this->parseCommandSubstitution($code, $position, $tokens);
        } elseif ("'" === $next) {
            $tokens[] = new ParsedToken($this->parseAnsiCString($code, $position), Scope::String);
        } elseif ('"' === $next) {
            $this->tokenizeDoubleQuotedString($code, $position, 2, $tokens);
        } else {
            $tokens[] = new ParsedToken($this->parseVariable($code, $position), Scope::Variable);
        }
    }

    /**
     * Parse an arithmetic expansion $((...)) or command ((...)): numbers, variables and
     * operators inside the delimiters.
     *
     * @param list<ParsedToken> $tokens
     */
    private function parseArithmetic(string $code, int &$position, array &$tokens): void
    {
        $length = strlen($code);
        $opening = '$' === $code[$position] ? '$((' : '((';
        $bodyStart = $position + strlen($opening);
        $close = $this->findClosingParenthesis($code, $bodyStart - 1);
        $tokens[] = new ParsedToken($opening, Scope::Punctuation);

        if ($close >= $length) {
            $closing = '';
            $bodyEnd = $length;
        } elseif ($close > $bodyStart && ')' === $code[$close - 1]) {
            $closing = '))';
            $bodyEnd = $close - 1;
        } else {
            $closing = ')';
            $bodyEnd = $close;
        }

        array_push($tokens, ...$this->tokenizeArithmetic(substr($code, $bodyStart, $bodyEnd - $bodyStart)));

        if ('' !== $closing) {
            $tokens[] = new ParsedToken($closing, Scope::Punctuation);
        }

        $position = min($close + 1, $length);
    }

    /**
     * Tokenize the body of an arithmetic expansion.
     *
     * @return list<ParsedToken>
     */
    private function tokenizeArithmetic(string $code): array
    {
        $tokens = [];
        $position = 0;
        $length = strlen($code);

        while ($position < $length) {
            $char = $code[$position];

            if (1 === preg_match('/\s+/A', $code, $match, 0, $position)) {
                $tokens[] = new ParsedToken($match[0], Scope::Whitespace);
            } elseif (1 === preg_match('/0[xX][0-9A-Fa-f]+|[0-9]+#[0-9A-Za-z@_]+|[0-9]+/A', $code, $match, 0, $position)) {
                $tokens[] = new ParsedToken($match[0], Scope::Number);
            } elseif (1 === preg_match('/[A-Za-z_]\w*/A', $code, $match, 0, $position)) {
                // Names inside arithmetic are variables, with or without $.
                $tokens[] = new ParsedToken($match[0], Scope::Variable);
            } elseif ('$' === $char) {
                $this->parseDollar($code, $position, $tokens);
                continue;
            } elseif ('`' === $char) {
                $this->parseCommandSubstitution($code, $position, $tokens);
                continue;
            } else {
                $tokens[] = new ParsedToken($char, str_contains('()[]', $char) ? Scope::Punctuation : Scope::Operator);
                ++$position;
                continue;
            }

            $position += strlen($match[0]);
        }

        return $tokens;
    }

    /**
     * Parse command substitution, $(...) or `...`: the delimiters, then the command parsed as Bash.
     *
     * @param list<ParsedToken> $tokens
     */
    private function parseCommandSubstitution(string $code, int &$position, array &$tokens): void
    {
        $length = strlen($code);

        if ('`' === $code[$position]) {
            $opening = '`';
            $close = $this->findClosingBacktick($code, $position + 1);
        } else {
            $opening = '$(';
            $close = $this->findClosingParenthesis($code, $position + 2);
        }

        $tokens[] = new ParsedToken($opening, Scope::Punctuation);
        $bodyStart = $position + strlen($opening);
        $body = substr($code, $bodyStart, min($close, $length) - $bodyStart);
        array_push($tokens, ...$this->parse($body)->getTokens());

        if ($close < $length) {
            $tokens[] = new ParsedToken($code[$close], Scope::Punctuation);
        }

        $position = min($close + 1, $length);
    }

    /**
     * Parse an ANSI-C quoted string ($'...'), where a backslash escapes the next character.
     */
    private function parseAnsiCString(string $code, int &$position): string
    {
        $start = $position;
        $length = strlen($code);
        $position += 2; // Skip $'

        while ($position < $length && "'" !== $code[$position]) {
            $position += '\\' === $code[$position] ? 2 : 1;
        }

        $position = min($position + 1, $length);

        return substr($code, $start, $position - $start);
    }

    /**
     * Parse a backslash escape outside quotes: \' and \" are literal characters, not quotes.
     *
     * @param list<ParsedToken> $tokens
     */
    private function parseEscape(string $code, int &$position, array &$tokens): void
    {
        $newline = 1 === preg_match('/\r?\n/A', $code, $match, 0, $position + 1) ? $match[0] : '';

        if ('' !== $newline) {
            // Line continuation: the command goes on, so pending here-docs wait for the next line end.
            $tokens[] = new ParsedToken('\\', Scope::Punctuation);
            $tokens[] = new ParsedToken($newline, Scope::Whitespace);
            $position += 1 + strlen($newline);

            return;
        }

        $escape = substr($code, $position, 2);
        $tokens[] = new ParsedToken($escape, Scope::String);
        $position += strlen($escape);
    }

    /**
     * Find the parenthesis that closes a $( or ( opened just before $start.
     *
     * Quotes, escapes, comments, backticks and nested parentheses are skipped. Returns the
     * offset of the closing parenthesis, or the code length when it is missing.
     */
    private function findClosingParenthesis(string $code, int $start): int
    {
        $length = strlen($code);
        $depth = 1;
        $position = $start;

        while ($position < $length) {
            $char = $code[$position];

            if ('\\' === $char) {
                $position += 2;
            } elseif ("'" === $char) {
                $this->parseSingleQuotedString($code, $position);
            } elseif ('"' === $char) {
                $this->parseDoubleQuotedString($code, $position);
            } elseif ('`' === $char) {
                $position = $this->findClosingBacktick($code, $position + 1) + 1;
            } elseif ('$' === $char && "'" === ($code[$position + 1] ?? '')) {
                $this->parseAnsiCString($code, $position);
            } elseif ('$' === $char && '{' === ($code[$position + 1] ?? '')) {
                $this->parseVariable($code, $position);
            } elseif ('#' === $char && ($position === $start || ctype_space($code[$position - 1]))) {
                $newline = strpos($code, "\n", $position);
                $position = false === $newline ? $length : $newline;
            } elseif ('(' === $char) {
                ++$depth;
                ++$position;
            } elseif (')' === $char && 0 === --$depth) {
                return $position;
            } else {
                ++$position;
            }
        }

        return $length;
    }

    /**
     * Find the backtick that closes a `...` command opened just before $start, or the code length.
     */
    private function findClosingBacktick(string $code, int $start): int
    {
        $length = strlen($code);
        $position = $start;

        while ($position < $length && '`' !== $code[$position]) {
            $position += '\\' === $code[$position] ? 2 : 1;
        }

        return min($position, $length);
    }
}
