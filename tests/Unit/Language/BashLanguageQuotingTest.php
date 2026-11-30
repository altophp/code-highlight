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
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Strings, escapes, here-docs and expansions in Bash.
 *
 * Plain words (command names such as `cat`, arguments, assignment names) keep `markup.text`:
 * their scope is not the subject here.
 */
#[CoversClass(BashLanguage::class)]
final class BashLanguageQuotingTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new BashLanguage();
    }

    public function testEscapedBackslashClosesDoubleQuotedString(): void
    {
        $this->assertSemanticTokens('echo "a\\\\" "b"', [
            ['echo', Scope::FunctionCall],
            ['"a\\\\"', Scope::String],
            ['"b"', Scope::String],
        ]);
    }

    public function testEscapedQuoteDoesNotCloseDoubleQuotedString(): void
    {
        $this->assertSemanticTokens('echo "a\\" pwd" "b\\\\\\" pwd"', [
            ['echo', Scope::FunctionCall],
            ['"a\\" pwd"', Scope::String],
            ['"b\\\\\\" pwd"', Scope::String],
        ]);
    }

    public function testSingleQuoteConcatenationWithEscapedQuote(): void
    {
        $this->assertSemanticTokens("echo 'can'\\''t' && pwd", [
            ['echo', Scope::FunctionCall],
            ["'can'", Scope::String],
            ["\\'", Scope::String],
            ["'t'", Scope::String],
            ['&', Scope::Operator],
            ['&', Scope::Operator],
            ['pwd', Scope::FunctionCall],
        ]);
    }

    public function testBackslashInsideSingleQuotesIsLiteral(): void
    {
        $this->assertSemanticTokens("echo 'a\\' pwd", [
            ['echo', Scope::FunctionCall],
            ["'a\\'", Scope::String],
            ['pwd', Scope::FunctionCall],
        ]);
    }

    public function testEscapesOutsideQuotesNeverOpenAString(): void
    {
        $this->assertSemanticTokens('echo \\" \\$ \\` \\\\ pwd', [
            ['echo', Scope::FunctionCall],
            ['\\"', Scope::String],
            ['\\$', Scope::String],
            ['\\`', Scope::String],
            ['\\\\', Scope::String],
            ['pwd', Scope::FunctionCall],
        ]);
    }

    public function testLineContinuation(): void
    {
        $this->assertSemanticTokens("echo \\\n  pwd \\\r\n", [
            ['echo', Scope::FunctionCall],
            [' ', Scope::Whitespace],
            ['\\', Scope::Punctuation],
            ["\n", Scope::Whitespace],
            ['  ', Scope::Whitespace],
            ['pwd', Scope::FunctionCall],
            [' ', Scope::Whitespace],
            ['\\', Scope::Punctuation],
            ["\r\n", Scope::Whitespace],
        ], ignoreWhitespace: false);
    }

    public function testAnsiCAndLocaleStrings(): void
    {
        $this->assertSemanticTokens("echo \$'it\\'s' \$\"msg\" pwd", [
            ['echo', Scope::FunctionCall],
            ["\$'it\\'s'", Scope::String],
            ['$"msg"', Scope::String],
            ['pwd', Scope::FunctionCall],
        ]);
    }

    public function testIndentedHereDocDelimiterClosesBody(): void
    {
        $this->assertSemanticTokens("cat <<-EOF\n\tbody \$x\n\tEOF\necho \"after\"", [
            ['cat', Scope::MarkupText],
            ['<<-', Scope::Operator],
            ['EOF', Scope::Keyword],
            ["\tbody \$x\n", Scope::String],
            ['EOF', Scope::Keyword],
            ['echo', Scope::FunctionCall],
            ['"after"', Scope::String],
        ]);
    }

    public function testIndentedDelimiterDoesNotCloseHereDocWithoutDash(): void
    {
        $this->assertSemanticTokens("cat <<EOF\n\tEOF\necho \"x\"\n", [
            ['cat', Scope::MarkupText],
            ['<<', Scope::Operator],
            ['EOF', Scope::Keyword],
            ["\tEOF\necho \"x\"\n", Scope::String],
        ]);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function quotedHereDocDelimiterProvider(): iterable
    {
        yield 'bare' => ['<<', 'EOF'];
        yield 'single quoted' => ['<<', "'EOF'"];
        yield 'double quoted' => ['<<', '"EOF"'];
        yield 'escaped' => ['<<', '\\EOF'];
        yield 'partly quoted' => ['<<', 'E"O"F'];
        yield 'dash and single quoted' => ['<<-', "'EOF'"];
        yield 'dash and double quoted' => ['<<-', '"EOF"'];
    }

    #[DataProvider('quotedHereDocDelimiterProvider')]
    public function testQuotesAreRemovedFromHereDocDelimiter(string $operator, string $word): void
    {
        // Only <<- strips the leading tabs that let the delimiter line be indented.
        $indent = '<<-' === $operator ? "\t" : '';
        $body = "{$indent}'\$x\"\n";

        $this->assertSemanticTokens("cat {$operator}{$word}\n{$body}{$indent}EOF\necho \"after\"", [
            ['cat', Scope::MarkupText],
            [$operator, Scope::Operator],
            ...self::delimiterTokens($word),
            [$body, Scope::String],
            ['EOF', Scope::Keyword],
            ['echo', Scope::FunctionCall],
            ['"after"', Scope::String],
        ]);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function unclosedHereDocProvider(): iterable
    {
        // Backticks are not quotes in a delimiter: the body waits for a line holding `EOF`.
        yield 'backtick delimiter closed by plain EOF' => ['`EOF`', "body\nEOF\necho \"x\" # c\n\$(pwd)\n"];
        yield 'quoted delimiter closed by a quoted line' => ["'EOF'", "body\n'EOF'\necho \"x\"\n"];
        yield 'no delimiter line at all' => ['EOF', "body\necho \"x\"\n\$(pwd)"];
    }

    #[DataProvider('unclosedHereDocProvider')]
    public function testUnclosedHereDocRunsToTheEndOfInput(string $word, string $rest): void
    {
        $code = "cat <<{$word}\n{$rest}";

        $this->assertSemanticTokens($code, [
            ['cat', Scope::MarkupText],
            ['<<', Scope::Operator],
            ...self::delimiterTokens($word),
            [$rest, Scope::String],
        ]);
        self::assertSame($code, $this->rebuild($code));
    }

    public function testBackslashInsideSingleQuotedDelimiterIsLiteral(): void
    {
        $this->assertSemanticTokens("cat <<'a\\b'\nab\na\\b\npwd", [
            ['cat', Scope::MarkupText],
            ['<<', Scope::Operator],
            ["'", Scope::String],
            ["a\\b", Scope::Keyword],
            ["'", Scope::String],
            ["ab\n", Scope::String],
            ["a\\b", Scope::Keyword],
            ['pwd', Scope::FunctionCall],
        ]);
    }

    public function testHereDocDelimiterMustFillTheLine(): void
    {
        $this->assertSemanticTokens("cat <<EOF\necho EOF\nEOF \nEOF\r\npwd", [
            ['cat', Scope::MarkupText],
            ['<<', Scope::Operator],
            ['EOF', Scope::Keyword],
            ["echo EOF\nEOF \n", Scope::String],
            ['EOF', Scope::Keyword],
            ['pwd', Scope::FunctionCall],
        ]);
    }

    public function testRestOfHereDocLineIsParsedAsCode(): void
    {
        $this->assertSemanticTokens("cat << EOF | grep \"x\" # note\n# body\nEOF\npwd", [
            ['cat', Scope::MarkupText],
            ['<<', Scope::Operator],
            ['EOF', Scope::Keyword],
            ['|', Scope::Operator],
            ['grep', Scope::MarkupText],
            ['"x"', Scope::String],
            ['# note', Scope::Comment],
            ["# body\n", Scope::String],
            ['EOF', Scope::Keyword],
            ['pwd', Scope::FunctionCall],
        ]);
    }

    public function testHereDocDelimiterEndsAtOperator(): void
    {
        $this->assertSemanticTokens("cat <<EOF;pwd\nbody\nEOF", [
            ['cat', Scope::MarkupText],
            ['<<', Scope::Operator],
            ['EOF', Scope::Keyword],
            [';', Scope::Operator],
            ['pwd', Scope::FunctionCall],
            ["body\n", Scope::String],
            ['EOF', Scope::Keyword],
        ]);
    }

    public function testHereDocBodiesFollowEachOtherInOrder(): void
    {
        $this->assertSemanticTokens("cat <<A <<-'B'\na\nA\n\tb\n\tB\npwd", [
            ['cat', Scope::MarkupText],
            ['<<', Scope::Operator],
            ['A', Scope::Keyword],
            ['<<-', Scope::Operator],
            ["'", Scope::String],
            ['B', Scope::Keyword],
            ["'", Scope::String],
            ["a\n", Scope::String],
            ['A', Scope::Keyword],
            ["\tb\n", Scope::String],
            ['B', Scope::Keyword],
            ['pwd', Scope::FunctionCall],
        ]);
    }

    public function testLineContinuationDelaysHereDocBody(): void
    {
        $this->assertSemanticTokens("cat <<EOF \\\n| grep\nbody\nEOF", [
            ['cat', Scope::MarkupText],
            ['<<', Scope::Operator],
            ['EOF', Scope::Keyword],
            ['\\', Scope::Punctuation],
            ['|', Scope::Operator],
            ['grep', Scope::MarkupText],
            ["body\n", Scope::String],
            ['EOF', Scope::Keyword],
        ]);
    }

    public function testHereDocOperatorWithoutDelimiter(): void
    {
        $this->assertSemanticTokens("cat <<\npwd", [
            ['cat', Scope::MarkupText],
            ['<<', Scope::Operator],
            ['pwd', Scope::FunctionCall],
        ]);
        $this->assertSemanticTokens('cat <<', [
            ['cat', Scope::MarkupText],
            ['<<', Scope::Operator],
        ]);
    }

    public function testHereDocWithoutBodyAtEndOfInput(): void
    {
        $this->assertSemanticTokens("cat <<EOF\n", [
            ['cat', Scope::MarkupText],
            ['<<', Scope::Operator],
            ['EOF', Scope::Keyword],
        ]);
    }

    public function testHereStringDoesNotOpenAHereDoc(): void
    {
        $this->assertSemanticTokens("cat <<< \"\$v\"\ncat <<<\$v\npwd", [
            ['cat', Scope::MarkupText],
            ['<<<', Scope::Operator],
            ['"', Scope::String],
            ['$v', Scope::Variable],
            ['"', Scope::String],
            ['cat', Scope::MarkupText],
            ['<<<', Scope::Operator],
            ['$v', Scope::Variable],
            ['pwd', Scope::FunctionCall],
        ]);
    }

    public function testArithmeticExpansion(): void
    {
        $this->assertSemanticTokens('echo $((x + 0x1F * (2#101 - $y) / ${z}[0]))', [
            ['echo', Scope::FunctionCall],
            ['$((', Scope::Punctuation],
            ['x', Scope::Variable],
            ['+', Scope::Operator],
            ['0x1F', Scope::Number],
            ['*', Scope::Operator],
            ['(', Scope::Punctuation],
            ['2#101', Scope::Number],
            ['-', Scope::Operator],
            ['$y', Scope::Variable],
            [')', Scope::Punctuation],
            ['/', Scope::Operator],
            ['${z}', Scope::Variable],
            ['[', Scope::Punctuation],
            ['0', Scope::Number],
            [']', Scope::Punctuation],
            ['))', Scope::Punctuation],
        ]);
    }

    public function testCommandSubstitutionInsideArithmetic(): void
    {
        $this->assertSemanticTokens('echo $((1 + $(pwd) + `pwd`))', [
            ['echo', Scope::FunctionCall],
            ['$((', Scope::Punctuation],
            ['1', Scope::Number],
            ['+', Scope::Operator],
            ['$(', Scope::Punctuation],
            ['pwd', Scope::FunctionCall],
            [')', Scope::Punctuation],
            ['+', Scope::Operator],
            ['`', Scope::Punctuation],
            ['pwd', Scope::FunctionCall],
            ['`', Scope::Punctuation],
            ['))', Scope::Punctuation],
        ]);
    }

    public function testArithmeticEdgeDelimiters(): void
    {
        $this->assertSemanticTokens('echo $(()) $((1) )', [
            ['echo', Scope::FunctionCall],
            ['$((', Scope::Punctuation],
            ['))', Scope::Punctuation],
            ['$((', Scope::Punctuation],
            ['1', Scope::Number],
            [')', Scope::Punctuation],
            [')', Scope::Punctuation],
        ]);
    }

    public function testUnclosedArithmetic(): void
    {
        $this->assertSemanticTokens('echo $((1 + 2', [
            ['echo', Scope::FunctionCall],
            ['$((', Scope::Punctuation],
            ['1', Scope::Number],
            ['+', Scope::Operator],
            ['2', Scope::Number],
        ]);
    }

    public function testNestedCommandSubstitutionWithQuotes(): void
    {
        $this->assertSemanticTokens('echo $(echo "a)b" \'c)\' $(pwd) $\'d)\' ${e%)}) "f"', [
            ['echo', Scope::FunctionCall],
            ['$(', Scope::Punctuation],
            ['echo', Scope::FunctionCall],
            ['"a)b"', Scope::String],
            ["'c)'", Scope::String],
            ['$(', Scope::Punctuation],
            ['pwd', Scope::FunctionCall],
            [')', Scope::Punctuation],
            ["\$'d)'", Scope::String],
            ['${e%)}', Scope::Variable],
            [')', Scope::Punctuation],
            ['"f"', Scope::String],
        ]);
    }

    public function testCommandSubstitutionSkipsEscapesBackticksAndComments(): void
    {
        $this->assertSemanticTokens("echo \$(pwd \\) `echo )` # )\n(pwd)) \"x\"", [
            ['echo', Scope::FunctionCall],
            ['$(', Scope::Punctuation],
            ['pwd', Scope::FunctionCall],
            ['\\)', Scope::String],
            ['`', Scope::Punctuation],
            ['echo', Scope::FunctionCall],
            [')', Scope::Punctuation],
            ['`', Scope::Punctuation],
            ['# )', Scope::Comment],
            ['(', Scope::Punctuation],
            ['pwd', Scope::FunctionCall],
            [')', Scope::Punctuation],
            [')', Scope::Punctuation],
            ['"x"', Scope::String],
        ]);
    }

    public function testCommentRunsToTheEndOfAnUnclosedSubstitution(): void
    {
        $this->assertSemanticTokens('echo $(#)', [
            ['echo', Scope::FunctionCall],
            ['$(', Scope::Punctuation],
            ['#)', Scope::Comment],
        ]);
    }

    public function testUnclosedCommandSubstitution(): void
    {
        $this->assertSemanticTokens('echo $(pwd', [
            ['echo', Scope::FunctionCall],
            ['$(', Scope::Punctuation],
            ['pwd', Scope::FunctionCall],
        ]);
        $this->assertSemanticTokens('echo `pwd', [
            ['echo', Scope::FunctionCall],
            ['`', Scope::Punctuation],
            ['pwd', Scope::FunctionCall],
        ]);
    }

    public function testBacktickSubstitutionWithEscapedBacktick(): void
    {
        $this->assertSemanticTokens('echo `echo \\`pwd\\`` "x"', [
            ['echo', Scope::FunctionCall],
            ['`', Scope::Punctuation],
            ['echo', Scope::FunctionCall],
            ['\\`', Scope::String],
            ['pwd', Scope::FunctionCall],
            ['\\`', Scope::String],
            ['`', Scope::Punctuation],
            ['"x"', Scope::String],
        ]);
    }

    /**
     * @return iterable<string, array{string, list<array{string, Scope}>}>
     */
    public static function doubleQuotedExpansionProvider(): iterable
    {
        $quote = ['"', Scope::String];

        yield 'variables' => ['"Hi $name, $1$?"', [
            ['"Hi ', Scope::String], ['$name', Scope::Variable], [', ', Scope::String],
            ['$1', Scope::Variable], ['$?', Scope::Variable], $quote,
        ]];
        yield 'command substitution with quotes' => ['"$(echo "a b")"', [
            $quote, ['$(', Scope::Punctuation], ['echo', Scope::FunctionCall], ['"a b"', Scope::String],
            [')', Scope::Punctuation], $quote,
        ]];
        yield 'nested command substitution' => ['"$(echo "$(pwd "q")")"', [
            $quote, ['$(', Scope::Punctuation], ['echo', Scope::FunctionCall], $quote, ['$(', Scope::Punctuation],
            ['pwd', Scope::FunctionCall], ['"q"', Scope::String], [')', Scope::Punctuation], $quote,
            [')', Scope::Punctuation], $quote,
        ]];
        yield 'arithmetic with parentheses' => ['"$(( (1 + 2) * 3 ))"', [
            $quote, ['$((', Scope::Punctuation], ['(', Scope::Punctuation], ['1', Scope::Number], ['+', Scope::Operator],
            ['2', Scope::Number], [')', Scope::Punctuation], ['*', Scope::Operator], ['3', Scope::Number],
            ['))', Scope::Punctuation], $quote,
        ]];
        yield 'backticks with quotes' => ['"`echo "x"`"', [
            $quote, ['`', Scope::Punctuation], ['echo', Scope::FunctionCall], ['"x"', Scope::String],
            ['`', Scope::Punctuation], $quote,
        ]];
        yield 'braced variable with quotes' => ['"${x:-"}"}"', [$quote, ['${x:-"}"}', Scope::Variable], $quote]];
        yield 'braced variable with escape' => ['"${x:-\\}}"', [$quote, ['${x:-\\}}', Scope::Variable], $quote]];
        yield 'nested braced variable' => ['"${x:-${y}}"', [$quote, ['${x:-${y}}', Scope::Variable], $quote]];
        yield 'escaped dollar' => ['"\\$(pwd"', [['"\\$(pwd"', Scope::String]]];
        yield 'dollar without a name' => ['"$ $\'x\' $"', [['"$ $\'x\' $"', Scope::String]]];
        yield 'locale string' => ['$"a $b"', [['$"a ', Scope::String], ['$b', Scope::Variable], $quote]];
    }

    /**
     * @param list<array{string, Scope}> $expected
     */
    #[DataProvider('doubleQuotedExpansionProvider')]
    public function testDoubleQuotedStringParsesItsExpansions(string $string, array $expected): void
    {
        $this->assertSemanticTokens("echo {$string} \"next\"", [
            ['echo', Scope::FunctionCall],
            ...$expected,
            ['"next"', Scope::String],
        ]);
    }

    /**
     * @return iterable<string, array{string, list<array{string, Scope}>}>
     */
    public static function variableProvider(): iterable
    {
        yield 'name' => ['$name_1', [['$name_1', Scope::Variable]]];
        yield 'single positional parameter' => ['$10', [['$1', Scope::Variable], ['0', Scope::Number]]];
        yield 'special parameters' => ['$?$#', [['$?', Scope::Variable], ['$#', Scope::Variable]]];
        yield 'nested braces' => ['${a:-${b}}', [['${a:-${b}}', Scope::Variable]]];
        yield 'unclosed braces' => ['${a', [['${a', Scope::Variable]]];
        yield 'lone dollar' => ['$', [['$', Scope::Variable]]];
    }

    /**
     * @param list<array{string, Scope}> $expected
     */
    #[DataProvider('variableProvider')]
    public function testVariables(string $code, array $expected): void
    {
        $this->assertSemanticTokens($code, $expected);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function roundTripProvider(): iterable
    {
        $files = glob(__DIR__ . '/../../Language/bash/*.sh') ?: [];
        $files[] = __DIR__ . '/../../../examples/languages/bash.sh';

        foreach ($files as $file) {
            yield basename(dirname($file)) . '/' . basename($file) => [(string) file_get_contents($file)];
        }
    }

    #[DataProvider('roundTripProvider')]
    public function testTokensRebuildTheSource(string $code): void
    {
        self::assertNotSame('', $code);
        self::assertSame($code, $this->rebuild($code));
    }

    /**
     * Every prefix of a dense input must parse and rebuild exactly: unclosed constructs at the
     * end of the input must never read past it, drop bytes or stall.
     */
    public function testEveryPrefixRebuildsTheSource(): void
    {
        $code = "x=\"a\\\\\" 'b'\\''c' \$'d\\'' \$\"e\" \$((1+\$(f \"g)\" `h \\`i\\``)+\${j:-\"}\"})) "
            . "<<-'K' <<<l <<\\M\n\tK\nM\n\\\n# n\n\${o \$10 \\";
        $length = strlen($code);

        for ($end = 0; $end <= $length; ++$end) {
            $prefix = substr($code, 0, $end);
            self::assertSame($prefix, $this->rebuild($prefix), "Prefix of {$end} bytes");
        }
    }

    /**
     * Tokens of a here-doc delimiter word: the quotes around a fully quoted word are strings.
     *
     * @return list<array{string, Scope}>
     */
    private static function delimiterTokens(string $word): array
    {
        if (1 === preg_match('/^([\'"])(\w+)\1$/', $word, $match)) {
            return [[$match[1], Scope::String], [$match[2], Scope::Keyword], [$match[1], Scope::String]];
        }

        return [[$word, Scope::Keyword]];
    }

    private function rebuild(string $code): string
    {
        return implode('', array_map(
            static fn(ParsedToken $token): string => $token->getText(),
            $this->parseCode($code)->getTokens(),
        ));
    }
}
