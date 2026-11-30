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

namespace Alto\Code\Highlight\Tests\Unit\Parser;

use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Parser\TokenPositions;
use Alto\Code\Highlight\Parser\TokenType;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(TokenPositions::class)]
final class TokenPositionsTest extends TestCase
{
    public function testAssignsByteOffsetsLinesAndColumns(): void
    {
        $stream = TokenPositions::assign(self::stream('ab', ' ', "c\nd", 'é', "\r\n", '', 'e'), "ab c\ndé\r\ne");

        self::assertSame(
            [
                ['ab', 0, 1, 0],
                [' ', 2, 1, 2],
                ["c\nd", 3, 1, 3],
                ['é', 6, 2, 1],
                ["\r\n", 8, 2, 3],
                ['', 10, 3, 0],
                ['e', 10, 3, 0],
            ],
            self::positions($stream),
        );
    }

    public function testPreservesTokenTextScopeAndType(): void
    {
        $stream = TokenPositions::assign(
            new ParsedStream([
                new ParsedToken('a', Scope::Keyword, TokenType::Keyword),
                new ParsedToken('b', Scope::String, TokenType::String),
            ]),
            'ab',
        );

        self::assertSame('b', $stream->tokens[1]->text);
        self::assertSame(Scope::String, $stream->tokens[1]->scope);
        self::assertSame(TokenType::String, $stream->tokens[1]->type);
        self::assertSame(1, $stream->tokens[1]->offset);
    }

    public function testReturnsTheSameStreamWhenPositionsAreAlreadyCorrect(): void
    {
        $stream = new ParsedStream([
            new ParsedToken("a\n", Scope::Keyword),
            new ParsedToken('b', Scope::Keyword, offset: 2, line: 2),
        ]);

        self::assertSame($stream, TokenPositions::assign($stream, "a\nb"));
    }

    public function testReplacesWrongParserProvidedPositions(): void
    {
        $stream = new ParsedStream([
            new ParsedToken('a', Scope::Keyword),
            new ParsedToken('b', Scope::Keyword, offset: 5, line: 3, column: 2),
        ]);

        self::assertSame([['a', 0, 1, 0], ['b', 1, 1, 1]], self::positions(TokenPositions::assign($stream, 'ab')));
    }

    public function testKeepsParserPositionsFromTheFirstTokenThatDiffersFromTheSource(): void
    {
        $stream = new ParsedStream([
            new ParsedToken("a\n", Scope::Keyword),
            new ParsedToken('x', Scope::Keyword, offset: 7, line: 4, column: 1),
            new ParsedToken('c', Scope::Keyword),
        ]);

        self::assertSame(
            [["a\n", 0, 1, 0], ['x', 7, 4, 1], ['c', 0, 1, 0]],
            self::positions(TokenPositions::assign($stream, "a\nbc")),
        );
    }

    public function testKeepsParserPositionsForTextBeyondTheEndOfTheSource(): void
    {
        $stream = TokenPositions::assign(self::stream('a', "b\n"), 'ab');

        self::assertSame([['a', 0, 1, 0], ["b\n", 0, 1, 0]], self::positions($stream));
    }

    public function testAssignsPositionsToAStreamThatStopsBeforeTheEndOfTheSource(): void
    {
        $stream = TokenPositions::assign(self::stream('a', 'b'), "ab\n");

        self::assertSame([['a', 0, 1, 0], ['b', 1, 1, 1]], self::positions($stream));
    }

    public function testHandlesAnEmptyStream(): void
    {
        $stream = new ParsedStream([]);

        self::assertSame($stream, TokenPositions::assign($stream, ''));
    }

    private static function stream(string ...$texts): ParsedStream
    {
        return new ParsedStream(array_map(
            static fn(string $text): ParsedToken => new ParsedToken($text, Scope::Keyword),
            array_values($texts),
        ));
    }

    /**
     * @return list<array{string, int, int, int}>
     */
    private static function positions(ParsedStream $stream): array
    {
        return array_map(
            static fn(ParsedToken $token): array => [$token->text, $token->offset, $token->line, $token->column],
            $stream->tokens,
        );
    }
}
