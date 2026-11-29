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

namespace Alto\Code\Highlight\Tests\Unit\Language;

use Alto\Code\Highlight\Language\BashLanguage;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(BashLanguage::class)]
final class BashLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new BashLanguage();
    }

    public function testForLoopHeader(): void
    {
        $this->assertSemanticTokens(
            'for f in *.txt; do cp "$f" out; done',
            [
                ['for', Scope::KeywordControl],
                ['f', Scope::MarkupText],
                ['in', Scope::KeywordControl],
                ['*', Scope::Operator],
                ['.txt', Scope::MarkupText],
                [';', Scope::Operator],
                ['do', Scope::KeywordControl],
                ['cp', Scope::MarkupText],
                ['"', Scope::String],
                ['$f', Scope::Variable],
                ['"', Scope::String],
                ['out', Scope::MarkupText],
                [';', Scope::Operator],
                ['done', Scope::KeywordControl],
            ],
        );
    }

    public function testSelectLoopHeader(): void
    {
        $this->assertSemanticTokens(
            'select opt in start quit; do break; done',
            [
                ['select', Scope::KeywordControl],
                ['opt', Scope::MarkupText],
                ['in', Scope::KeywordControl],
                ['start', Scope::MarkupText],
                ['quit', Scope::MarkupText],
                [';', Scope::Operator],
                ['do', Scope::KeywordControl],
                ['break', Scope::KeywordControl],
                [';', Scope::Operator],
                ['done', Scope::KeywordControl],
            ],
        );
    }

    public function testCaseHeaderWithQuotedSubject(): void
    {
        $this->assertSemanticTokens(
            'case "$1" in',
            [
                ['case', Scope::KeywordControl],
                ['"', Scope::String],
                ['$1', Scope::Variable],
                ['"', Scope::String],
                ['in', Scope::KeywordControl],
            ],
        );
    }

    public function testCaseHeaderWithMultiTokenSubject(): void
    {
        $this->assertSemanticTokens(
            'case ${a}_$b in',
            [
                ['case', Scope::KeywordControl],
                ['${a}', Scope::Variable],
                ['_', Scope::MarkupText],
                ['$b', Scope::Variable],
                ['in', Scope::KeywordControl],
            ],
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function inOutsideHeaderProvider(): iterable
    {
        yield 'argument' => ['echo in'];
        yield 'search pattern' => ['grep -r in'];
        yield 'first word' => ['in'];
        yield 'two words after for' => ['for a b in'];
        yield 'directly after for' => ['for in'];
        yield 'after another keyword' => ['while x in'];
    }

    #[DataProvider('inOutsideHeaderProvider')]
    public function testInOutsideLoopHeaderIsPlainWord(string $code): void
    {
        $tokens = $this->parseCode($code)->getTokens();
        $last = $tokens[count($tokens) - 1];

        self::assertSame('in', $last->getText());
        self::assertSame(Scope::MarkupText, $last->getScope());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function addedKeywordProvider(): iterable
    {
        foreach (['select', 'until', 'time', 'coproc', 'break', 'continue'] as $keyword) {
            yield $keyword => [$keyword];
        }
    }

    #[DataProvider('addedKeywordProvider')]
    public function testAddedKeywords(string $keyword): void
    {
        $this->assertSemanticTokens($keyword, [[$keyword, Scope::KeywordControl]]);
    }

    public function testKeywordsAreCaseSensitive(): void
    {
        $this->assertSemanticTokens('FOR In Done', [
            ['FOR', Scope::MarkupText],
            ['In', Scope::MarkupText],
            ['Done', Scope::MarkupText],
        ]);
    }

    public function testCommandArgumentsArePlainWords(): void
    {
        $this->assertSemanticTokens(
            'npm install --save typescript',
            [
                ['npm', Scope::MarkupText],
                ['install', Scope::MarkupText],
                ['--save', Scope::MarkupText],
                ['typescript', Scope::MarkupText],
            ],
        );
    }

    public function testAssignmentNamesAreVariables(): void
    {
        $this->assertSemanticTokens(
            'count=0; local name="x"; PATH+=":/opt"; export HOME=/root',
            [
                ['count', Scope::Variable],
                ['=', Scope::Operator],
                ['0', Scope::Number],
                [';', Scope::Operator],
                ['local', Scope::KeywordControl],
                ['name', Scope::Variable],
                ['=', Scope::Operator],
                ['"x"', Scope::String],
                [';', Scope::Operator],
                ['PATH', Scope::Variable],
                ['+', Scope::Operator],
                ['=', Scope::Operator],
                ['":/opt"', Scope::String],
                [';', Scope::Operator],
                ['export', Scope::KeywordControl],
                ['HOME', Scope::Variable],
                ['=', Scope::Operator],
                ['/root', Scope::MarkupText],
            ],
        );
    }

    public function testOptionValueAndComparisonOperandAreNotAssignments(): void
    {
        $this->assertSemanticTokens(
            'make --prefix=/usr; [ a = b ]',
            [
                ['make', Scope::MarkupText],
                ['--prefix=/usr', Scope::MarkupText],
                [';', Scope::Operator],
                ['[', Scope::Punctuation],
                ['a', Scope::MarkupText],
                ['=', Scope::Operator],
                ['b', Scope::MarkupText],
                [']', Scope::Punctuation],
            ],
        );
    }

    public function testBuiltinsKeepFunctionScope(): void
    {
        $this->assertSemanticTokens('echo done', [
            ['echo', Scope::FunctionCall],
            ['done', Scope::KeywordControl],
        ]);
    }

    /**
     * @return iterable<string, array{string, list<array{string, Scope}>}>
     */
    public static function bracketOperatorProvider(): iterable
    {
        yield 'double brackets' => ['[[ -n $x ]]', [
            ['[', Scope::Punctuation], ['[', Scope::Punctuation], ['-n', Scope::KeywordOperator],
            ['$x', Scope::Variable], [']', Scope::Punctuation], [']', Scope::Punctuation],
        ]];
        yield 'single brackets' => ['if [ $a -eq 1 ]; then', [
            ['if', Scope::KeywordControl], ['[', Scope::Punctuation], ['$a', Scope::Variable],
            ['-eq', Scope::KeywordOperator], ['1', Scope::Number], [']', Scope::Punctuation],
            [';', Scope::Operator], ['then', Scope::KeywordControl],
        ]];
        yield 'after the brackets' => ['[ -f a ] && ls -f', [
            ['[', Scope::Punctuation], ['-f', Scope::KeywordOperator], ['a', Scope::MarkupText],
            [']', Scope::Punctuation], ['&', Scope::Operator], ['&', Scope::Operator],
            ['ls', Scope::MarkupText], ['-f', Scope::MarkupText],
        ]];
        yield 'test builtin' => ['test -n x', [
            ['test', Scope::FunctionCall], ['-n', Scope::MarkupText], ['x', Scope::MarkupText],
        ]];
        yield 'next line' => ["[ -d a\nls -d", [
            ['[', Scope::Punctuation], ['-d', Scope::KeywordOperator], ['a', Scope::MarkupText],
            ['ls', Scope::MarkupText], ['-d', Scope::MarkupText],
        ]];
        yield 'glob bracket' => ['ls [ab]-x', [
            ['ls', Scope::MarkupText], ['[', Scope::Punctuation], ['ab', Scope::MarkupText],
            [']', Scope::Punctuation], ['-x', Scope::MarkupText],
        ]];
        yield 'option word' => ['[[ -name == x ]]', [
            ['[', Scope::Punctuation], ['[', Scope::Punctuation], ['-name', Scope::MarkupText],
            ['=', Scope::Operator], ['=', Scope::Operator], ['x', Scope::MarkupText],
            [']', Scope::Punctuation], [']', Scope::Punctuation],
        ]];
    }

    /**
     * @param list<array{string, Scope}> $expected
     */
    #[DataProvider('bracketOperatorProvider')]
    public function testTestOperatorsInsideBrackets(string $code, array $expected): void
    {
        $this->assertSemanticTokens($code, $expected);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function builtinProvider(): iterable
    {
        foreach (['unset', 'alias', 'unalias', 'command', 'exec', 'eval', 'source', 'wait', 'trap', 'let'] as $builtin) {
            yield $builtin => [$builtin];
        }
    }

    #[DataProvider('builtinProvider')]
    public function testBuiltinCommands(string $builtin): void
    {
        $this->assertSemanticTokens("{$builtin} x", [[$builtin, Scope::FunctionCall], ['x', Scope::MarkupText]]);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function externalCommandProvider(): iterable
    {
        foreach (['ls', 'rm', 'cp', 'mv', 'mkdir', 'rmdir', 'touch', 'cat', 'grep', 'sed', 'awk', 'npm'] as $command) {
            yield $command => [$command];
        }
    }

    #[DataProvider('externalCommandProvider')]
    public function testExternalCommandsArePlainWords(string $command): void
    {
        $this->assertSemanticTokens("{$command} x", [[$command, Scope::MarkupText], ['x', Scope::MarkupText]]);
    }

    /**
     * @return iterable<string, array{string, list<array{string, Scope}>}>
     */
    public static function functionDefinitionProvider(): iterable
    {
        $body = [['{', Scope::Punctuation], [':', Scope::Operator], [';', Scope::Operator], ['}', Scope::Punctuation]];

        yield 'keyword' => ['function greet { :; }', [['function', Scope::KeywordControl], ['greet', Scope::FunctionDefinition], ...$body]];
        yield 'keyword and parentheses' => ['function greet() { :; }', [
            ['function', Scope::KeywordControl], ['greet', Scope::FunctionDefinition],
            ['(', Scope::Punctuation], [')', Scope::Punctuation], ...$body,
        ]];
        yield 'parentheses' => ['  my-func () { :; }', [
            ['my-func', Scope::FunctionDefinition], ['(', Scope::Punctuation], [')', Scope::Punctuation], ...$body,
        ]];
        yield 'after a semicolon' => ['x; f() { :; }', [
            ['x', Scope::MarkupText], [';', Scope::Operator], ['f', Scope::FunctionDefinition],
            ['(', Scope::Punctuation], [')', Scope::Punctuation], ...$body,
        ]];
        yield 'argument' => ['echo f()', [
            ['echo', Scope::FunctionCall], ['f', Scope::MarkupText], ['(', Scope::Punctuation], [')', Scope::Punctuation],
        ]];
        yield 'call' => ['greet', [['greet', Scope::MarkupText]]];
    }

    /**
     * @param list<array{string, Scope}> $expected
     */
    #[DataProvider('functionDefinitionProvider')]
    public function testFunctionDefinitionNames(string $code, array $expected): void
    {
        $this->assertSemanticTokens($code, $expected);
    }

    /**
     * @return iterable<string, array{string, list<array{string, Scope}>}>
     */
    public static function wordProvider(): iterable
    {
        yield 'paths' => ['cd /tmp ./a.sh ~/bin ../x', [
            ['cd', Scope::FunctionCall], ['/tmp', Scope::MarkupText], ['./a.sh', Scope::MarkupText],
            ['~/bin', Scope::MarkupText], ['../x', Scope::MarkupText],
        ]];
        yield 'options' => ['ls -la --color=auto', [
            ['ls', Scope::MarkupText], ['-la', Scope::MarkupText], ['--color=auto', Scope::MarkupText],
        ]];
        yield 'word with punctuation' => ['scp user@host:a.tar.gz,b x-y', [
            ['scp', Scope::MarkupText], ['user@host:a.tar.gz,b', Scope::MarkupText], ['x-y', Scope::MarkupText],
        ]];
        yield 'builtin and keyword only as whole words' => ['echo.sh done-x', [
            ['echo.sh', Scope::MarkupText], ['done-x', Scope::MarkupText],
        ]];
        yield 'numbers' => ['exit 0; echo 1.5 {1..3} 2>&1', [
            ['exit', Scope::FunctionCall], ['0', Scope::Number], [';', Scope::Operator], ['echo', Scope::FunctionCall],
            ['1.5', Scope::MarkupText], ['{', Scope::Punctuation], ['1..3', Scope::MarkupText], ['}', Scope::Punctuation],
            ['2', Scope::Number], ['>', Scope::Operator], ['&', Scope::Operator], ['1', Scope::Number],
        ]];
        yield 'lone signs' => ['cat - / ..', [
            ['cat', Scope::MarkupText], ['-', Scope::Operator], ['/', Scope::Operator],
            ['.', Scope::Punctuation], ['.', Scope::Punctuation],
        ]];
    }

    /**
     * @param list<array{string, Scope}> $expected
     */
    #[DataProvider('wordProvider')]
    public function testWords(string $code, array $expected): void
    {
        $this->assertSemanticTokens($code, $expected);
    }

    public function testArithmeticCommand(): void
    {
        $this->assertSemanticTokens('((n += 2)); for ((i = 0; i < n; i++)); do', [
            ['((', Scope::Punctuation],
            ['n', Scope::Variable],
            ['+', Scope::Operator],
            ['=', Scope::Operator],
            ['2', Scope::Number],
            ['))', Scope::Punctuation],
            [';', Scope::Operator],
            ['for', Scope::KeywordControl],
            ['((', Scope::Punctuation],
            ['i', Scope::Variable],
            ['=', Scope::Operator],
            ['0', Scope::Number],
            [';', Scope::Operator],
            ['i', Scope::Variable],
            ['<', Scope::Operator],
            ['n', Scope::Variable],
            [';', Scope::Operator],
            ['i', Scope::Variable],
            ['+', Scope::Operator],
            ['+', Scope::Operator],
            ['))', Scope::Punctuation],
            [';', Scope::Operator],
            ['do', Scope::KeywordControl],
        ]);
    }
}
