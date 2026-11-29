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

use Alto\Code\Highlight\CodeParser;
use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Language\Languages;
use Alto\Code\Highlight\Language\RstLanguage;
use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\Theme\AltoTheme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(RstLanguage::class)]
final class RstLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new RstLanguage();
    }

    public function testIdentifierIsRst(): void
    {
        self::assertSame('rst', (new RstLanguage())->getIdentifier());
    }

    public function testDefaultRegistryHighlightsRst(): void
    {
        $identifiers = array_map(
            static fn(LanguageInterface $language): string => $language->getIdentifier(),
            Languages::getDefaultLanguages(),
        );

        self::assertContains('rst', $identifiers);

        $html = (new Highlighter(new AltoTheme()))->highlight('Use ``code``.', 'RST');

        self::assertStringContainsString('language-rst', $html);
        self::assertStringContainsString('<span class="alto-string">``code``</span>', $html);
    }

    public function testSectionTitles(): void
    {
        $this->assertSemanticTokens(
            "=======\n Title\n=======\n\nSection\n-------\n\nGo\n==",
            [
                ['=======', Scope::SectionName],
                ['Title', Scope::SectionName],
                ['=======', Scope::SectionName],
                ['Section', Scope::SectionName],
                ['-------', Scope::SectionName],
                ['Go', Scope::SectionName],
                ['==', Scope::SectionName],
            ],
        );
    }

    public function testInlineMarkupInTitlesKeepsItsScope(): void
    {
        $this->assertSemanticTokens(
            "Using ``code`` and *em*\n=======================\n\n=====\n A |b|\n=====",
            [
                ['Using ', Scope::SectionName],
                ['``code``', Scope::String],
                [' and ', Scope::SectionName],
                ['*', Scope::Punctuation],
                ['em', Scope::Keyword],
                ['*', Scope::Punctuation],
                ['=======================', Scope::SectionName],
                ['=====', Scope::SectionName],
                ['A ', Scope::SectionName],
                ['|', Scope::Punctuation],
                ['b', Scope::Variable],
                ['|', Scope::Punctuation],
                ['=====', Scope::SectionName],
            ],
        );
    }

    public function testUnderlineTooShortForItsTitleIsText(): void
    {
        $this->assertSemanticTokens(
            "A longer paragraph\n===\n\n----\n\n::",
            [
                ['A longer paragraph', Scope::MarkupText],
                ['===', Scope::MarkupText],
                ['----', Scope::Punctuation],
                ['::', Scope::Punctuation],
            ],
        );
    }

    public function testInlineMarkup(): void
    {
        $this->assertSemanticTokens(
            'A *b* **c** ``d`` `e` |f| _`g`.',
            [
                ['A ', Scope::MarkupText],
                ['*', Scope::Punctuation],
                ['b', Scope::Keyword],
                ['*', Scope::Punctuation],
                [' ', Scope::MarkupText],
                ['**', Scope::Punctuation],
                ['c', Scope::Keyword],
                ['**', Scope::Punctuation],
                [' ', Scope::MarkupText],
                ['``d``', Scope::String],
                [' ', Scope::MarkupText],
                ['`', Scope::Punctuation],
                ['e', Scope::AttributeValue],
                ['`', Scope::Punctuation],
                [' ', Scope::MarkupText],
                ['|', Scope::Punctuation],
                ['f', Scope::Variable],
                ['|', Scope::Punctuation],
                [' ', Scope::MarkupText],
                ['_', Scope::Punctuation],
                ['`', Scope::Punctuation],
                ['g', Scope::AttributeName],
                ['`', Scope::Punctuation],
                ['.', Scope::MarkupText],
            ],
        );
    }

    public function testRolesBeforeAndAfterInterpretedText(): void
    {
        $this->assertSemanticTokens(
            ':ref:`label <target>` :py:func:`len` `x`:sup:',
            [
                [':ref:', Scope::FunctionCall],
                ['`', Scope::Punctuation],
                ['label', Scope::AttributeValue],
                ['<', Scope::Punctuation],
                ['target', Scope::AttributeValue],
                ['>', Scope::Punctuation],
                ['`', Scope::Punctuation],
                [' ', Scope::MarkupText],
                [':py:func:', Scope::FunctionCall],
                ['`', Scope::Punctuation],
                ['len', Scope::AttributeValue],
                ['`', Scope::Punctuation],
                [' ', Scope::MarkupText],
                ['`', Scope::Punctuation],
                ['x', Scope::AttributeValue],
                ['`', Scope::Punctuation],
                [':sup:', Scope::FunctionCall],
            ],
        );
    }

    public function testHyperlinkFootnoteAndCitationReferences(): void
    {
        $this->assertSemanticTokens(
            '`Alto <https://alto.dev>`_ name_ anon__ [1]_ [#]_ [CIT2002]_ https://example.com.',
            [
                ['`', Scope::Punctuation],
                ['Alto', Scope::AttributeValue],
                ['<', Scope::Punctuation],
                ['https://alto.dev', Scope::AttributeValue],
                ['>', Scope::Punctuation],
                ['`_', Scope::Punctuation],
                [' ', Scope::MarkupText],
                ['name', Scope::AttributeValue],
                ['_', Scope::Punctuation],
                [' ', Scope::MarkupText],
                ['anon', Scope::AttributeValue],
                ['__', Scope::Punctuation],
                [' ', Scope::MarkupText],
                ['[', Scope::Punctuation],
                ['1', Scope::AttributeValue],
                [']_', Scope::Punctuation],
                [' ', Scope::MarkupText],
                ['[', Scope::Punctuation],
                ['#', Scope::AttributeValue],
                [']_', Scope::Punctuation],
                [' ', Scope::MarkupText],
                ['[', Scope::Punctuation],
                ['CIT2002', Scope::AttributeValue],
                [']_', Scope::Punctuation],
                [' https://example.com', Scope::MarkupText],
                ['.', Scope::MarkupText],
            ],
        );
    }

    public function testStandaloneUriIsPlainTextWithoutInlineMarkup(): void
    {
        $this->assertSemanticTokens(
            'See https://example.com/a_b_*c*_ and mailto:team@example.com, then *emphasis*.',
            [
                ['See https://example.com/a_b_*c*_', Scope::MarkupText],
                [' and mailto:team@example.com', Scope::MarkupText],
                [', then ', Scope::MarkupText],
                ['*', Scope::Punctuation],
                ['emphasis', Scope::Keyword],
                ['*', Scope::Punctuation],
                ['.', Scope::MarkupText],
            ],
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function plainTextProvider(): iterable
    {
        yield 'spaced asterisks' => ['2 * 3 * 4'];
        yield 'quoted asterisk' => ["'*' and (*)"];
        yield 'escaped markup' => ['\\*not emphasis\\*'];
        yield 'word characters around the delimiter' => ['a*b*c and snake_case'];
        yield 'unclosed emphasis' => ['*open and **open'];
        yield 'whitespace before the end-string' => ['*text *'];
    }

    #[DataProvider('plainTextProvider')]
    public function testTextThatIsNotInlineMarkup(string $text): void
    {
        $tokens = $this->parseCode($text)->getTokens();

        foreach ($tokens as $token) {
            self::assertSame(Scope::MarkupText, $token->getScope(), $token->getText());
        }
    }

    public function testInlineMarkupSpansLinesOfAParagraph(): void
    {
        $this->assertSemanticTokens(
            "A *multi\n  line* span",
            [
                ['A ', Scope::MarkupText],
                ['*', Scope::Punctuation],
                ["multi\n  line", Scope::Keyword],
                ['*', Scope::Punctuation],
                [' span', Scope::MarkupText],
            ],
        );
    }

    public function testDirectiveWithArgumentOptionsAndBody(): void
    {
        $this->assertSemanticTokens(
            ".. image:: logo.png\n   :alt: The *logo*\n\n.. note::\n\n   Body ``text``.",
            [
                ['..', Scope::Punctuation],
                ['image', Scope::Keyword],
                ['::', Scope::Punctuation],
                ['logo.png', Scope::AttributeValue],
                [':alt:', Scope::AttributeName],
                ['The ', Scope::MarkupText],
                ['*', Scope::Punctuation],
                ['logo', Scope::Keyword],
                ['*', Scope::Punctuation],
                ['..', Scope::Punctuation],
                ['note', Scope::Keyword],
                ['::', Scope::Punctuation],
                ['Body ', Scope::MarkupText],
                ['``text``', Scope::String],
                ['.', Scope::MarkupText],
            ],
        );
    }

    public function testCodeBlockBodyIsLiteralWithoutEmbedding(): void
    {
        $this->assertSemanticTokens(
            ".. code-block:: php\n   :linenos:\n\n   echo 1;\n\n   echo 2;\n\nAfter",
            [
                ['..', Scope::Punctuation],
                ['code-block', Scope::Keyword],
                ['::', Scope::Punctuation],
                ['php', Scope::AttributeValue],
                [':linenos:', Scope::AttributeName],
                ['echo 1;', Scope::String],
                ['echo 2;', Scope::String],
                ['After', Scope::MarkupText],
            ],
        );
    }

    public function testCodeBlockBodyUsesTheEmbeddedLanguage(): void
    {
        $code = ".. code-block:: php\n\n   echo 1;\n\nAfter";
        $stream = (new CodeParser())->parse($code, 'rst');

        self::assertSame($code, $stream->toString());

        $scopes = [];
        foreach ($stream->getTokens() as $token) {
            $scopes[trim($token->getText())] = $token->getScope();
        }

        self::assertStringStartsWith('keyword', $scopes['echo']->value);
        self::assertSame(Scope::Number, $scopes['1']);
        self::assertSame(Scope::MarkupText, $scopes['After']);
    }

    public function testUnknownEmbeddedLanguageKeepsTheLiteralBody(): void
    {
        $code = ".. code-block:: nope\n\n   some code";
        $tokens = (new CodeParser())->parse($code, 'rst')->getTokens();
        $last = $tokens[count($tokens) - 1];

        self::assertSame('some code', $last->getText());
        self::assertSame(Scope::String, $last->getScope());
    }

    public function testHyperlinkTargetsFootnotesAndSubstitutionDefinitions(): void
    {
        $this->assertSemanticTokens(
            ".. _Alto: https://alto.dev\n.. [1] Note *text*.\n.. |sub| replace:: **bold**\n__ https://anon.example",
            [
                ['..', Scope::Punctuation],
                ['_', Scope::Punctuation],
                ['Alto', Scope::AttributeName],
                [':', Scope::Punctuation],
                ['https://alto.dev', Scope::AttributeValue],
                ['..', Scope::Punctuation],
                ['[', Scope::Punctuation],
                ['1', Scope::AttributeName],
                [']', Scope::Punctuation],
                ['Note ', Scope::MarkupText],
                ['*', Scope::Punctuation],
                ['text', Scope::Keyword],
                ['*', Scope::Punctuation],
                ['.', Scope::MarkupText],
                ['..', Scope::Punctuation],
                ['|', Scope::Punctuation],
                ['sub', Scope::Variable],
                ['|', Scope::Punctuation],
                ['replace', Scope::Keyword],
                ['::', Scope::Punctuation],
                ['**', Scope::Punctuation],
                ['bold', Scope::Keyword],
                ['**', Scope::Punctuation],
                ['__', Scope::Punctuation],
                ['https://anon.example', Scope::AttributeValue],
            ],
        );
    }

    public function testQuotedAndAnonymousTargetsAndEmbeddedTargets(): void
    {
        $this->assertSemanticTokens(
            ".. _`Two words`: https://a.example\n.. __: https://b.example\n\n`<https://c.example>`_ `a <b> c`_",
            [
                ['..', Scope::Punctuation],
                ['_', Scope::Punctuation],
                ['`', Scope::Punctuation],
                ['Two words', Scope::AttributeName],
                ['`', Scope::Punctuation],
                [':', Scope::Punctuation],
                ['https://a.example', Scope::AttributeValue],
                ['..', Scope::Punctuation],
                ['__', Scope::Punctuation],
                [':', Scope::Punctuation],
                ['https://b.example', Scope::AttributeValue],
                ['`', Scope::Punctuation],
                ['<', Scope::Punctuation],
                ['https://c.example', Scope::AttributeValue],
                ['>', Scope::Punctuation],
                ['`_', Scope::Punctuation],
                [' ', Scope::MarkupText],
                ['`', Scope::Punctuation],
                ['a <b> c', Scope::AttributeValue],
                ['`_', Scope::Punctuation],
            ],
        );
    }

    public function testCommentsIncludeTheirIndentedBlock(): void
    {
        $this->assertSemanticTokens(
            ".. A comment\n   continued.\n\n..\n\n   Quote.",
            [
                ['.. A comment', Scope::Comment],
                ['continued.', Scope::Comment],
                ['..', Scope::Comment],
                ['Quote.', Scope::MarkupText],
            ],
        );
    }

    public function testListsFieldsAndLineBlocks(): void
    {
        $this->assertSemanticTokens(
            ":Author: Jane\n\n- one\n* two\n3. three\n(d) four\n#. five\n\n| line",
            [
                [':Author:', Scope::AttributeName],
                ['Jane', Scope::MarkupText],
                ['-', Scope::TagName],
                ['one', Scope::MarkupText],
                ['*', Scope::TagName],
                ['two', Scope::MarkupText],
                ['3.', Scope::TagName],
                ['three', Scope::MarkupText],
                ['(d)', Scope::TagName],
                ['four', Scope::MarkupText],
                ['#.', Scope::TagName],
                ['five', Scope::MarkupText],
                ['|', Scope::Punctuation],
                ['line', Scope::MarkupText],
            ],
        );
    }

    public function testLiteralBlocksAndDoctest(): void
    {
        $this->assertSemanticTokens(
            "Example::\n\n    code *not emphasis*\n\nText\n\n>>> 1 + 1\n2",
            [
                ['Example', Scope::MarkupText],
                ['::', Scope::Punctuation],
                ['code *not emphasis*', Scope::String],
                ['Text', Scope::MarkupText],
                ['>>> 1 + 1', Scope::String],
                ['2', Scope::String],
            ],
        );
    }

    public function testGridAndSimpleTables(): void
    {
        $this->assertSemanticTokens(
            "+---+---+\n| a | *b* |\n+===+===+\n\n===  ===\nx    y\n===  ===",
            [
                ['+---+---+', Scope::Punctuation],
                ['|', Scope::Punctuation],
                ['a', Scope::MarkupText],
                ['|', Scope::Punctuation],
                ['*', Scope::Punctuation],
                ['b', Scope::Keyword],
                ['*', Scope::Punctuation],
                ['|', Scope::Punctuation],
                ['+===+===+', Scope::Punctuation],
                ['===  ===', Scope::Punctuation],
                ['x    y', Scope::MarkupText],
                ['===  ===', Scope::Punctuation],
            ],
        );
    }

    public function testCrlfLineEndingsStayInWhitespace(): void
    {
        $code = "Title\r\n=====\r\n\r\n.. note::\r\n\r\n   Body\r\n";

        self::assertSame($code, $this->parseCode($code)->toString());

        $this->assertSemanticTokens(
            $code,
            [
                ['Title', Scope::SectionName],
                ['=====', Scope::SectionName],
                ['..', Scope::Punctuation],
                ['note', Scope::Keyword],
                ['::', Scope::Punctuation],
                ['Body', Scope::MarkupText],
            ],
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function malformedInputProvider(): iterable
    {
        yield 'lone delimiters' => ["*\n**\n`\n``\n|\n_\n__\n[\n:\n::\n..\n"];
        yield 'unterminated constructs' => ['*a **b ``c `d |e _`f [1 :ref:`g .. _h'];
        yield 'markup characters only' => [str_repeat('*`|_[:\\', 50)];
        yield 'nested explicit markup' => [".. note::\n   .. code-block:: php\n      .. |x| image::\n         :alt:\n"];
        yield 'titles without text' => ["===\n===\n===\n\n---\n"];
        yield 'trailing backslash' => ['text \\'];
        yield 'invalid UTF-8' => ["\xFF\xFE *\xC3* ``\xE2\x80``"];
        yield 'carriage returns only' => ["a\rb\r\r* c\r"];
    }

    #[DataProvider('malformedInputProvider')]
    public function testMalformedInputTerminatesAndRoundTrips(string $code): void
    {
        $stream = $this->parseCode($code);

        self::assertSame($code, $stream->toString());

        foreach ($stream->getTokens() as $token) {
            self::assertNotSame('', $token->getText());

            if (Scope::Whitespace === $token->getScope()) {
                self::assertSame('', trim($token->getText()));
            }
        }
    }

    public function testAdversarialInputStaysLinear(): void
    {
        $inputs = [
            str_repeat('**a ', 25_000),
            str_repeat('`a ', 25_000),
            ' ' . str_repeat('a-', 50_000) . '_',
            str_repeat(':a:', 25_000),
            str_repeat("a::\n\n ", 10_000),
        ];

        foreach ($inputs as $code) {
            $start = microtime(true);
            $stream = $this->parseCode($code);

            self::assertSame($code, $stream->toString());
            self::assertLessThan(2.0, microtime(true) - $start);
        }
    }

    public function testParserStateDoesNotLeakBetweenCalls(): void
    {
        $language = new RstLanguage();
        $language->parse("+---+\n| a\n``open");

        $tokens = $language->parse('| b')->getTokens();

        self::assertSame('|', $tokens[0]->getText());
        self::assertSame(Scope::Punctuation, $tokens[0]->getScope());
    }

    public function testEmptyInputProducesAnEmptyStream(): void
    {
        self::assertTrue((new RstLanguage())->parse('')->isEmpty());
    }
}
