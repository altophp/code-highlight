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

namespace Alto\Code\Highlight\Tests\Unit\Language\C;

use Alto\Code\Highlight\Language\C\CBlockKind;
use Alto\Code\Highlight\Language\C\CDialect;
use Alto\Code\Highlight\Language\C\CSemanticParser;
use Alto\Code\Highlight\Language\C\CToken;
use Alto\Code\Highlight\Language\C\CTokenType;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;

#[CoversClass(CSemanticParser::class)]
#[CoversClass(CBlockKind::class)]
#[CoversClass(CDialect::class)]
#[CoversClass(CToken::class)]
#[CoversClass(CTokenType::class)]
final class CSemanticParserTest extends TestCase
{
    public function testAssignsOneScopePerToken(): void
    {
        $tokens = [
            new CToken('int', CTokenType::Keyword),
            new CToken(' ', CTokenType::Whitespace),
            new CToken('main', CTokenType::Identifier),
            new CToken('(', CTokenType::Punctuation),
            new CToken(')', CTokenType::Punctuation),
            new CToken(';', CTokenType::Punctuation),
        ];

        $scopes = array_map(
            static fn(ParsedToken $token): Scope => $token->getScope(),
            (new CSemanticParser())->parse($tokens)->getTokens(),
        );

        self::assertSame([Scope::BuiltInType, Scope::Whitespace, Scope::FunctionDefinition, Scope::Punctuation, Scope::Punctuation, Scope::Punctuation], $scopes);
    }

    public function testMapsLexicalTokenTypes(): void
    {
        $tokens = [
            new CToken('// c', CTokenType::Comment),
            new CToken('/** d */', CTokenType::DocComment),
            new CToken('#pragma', CTokenType::Directive),
            new CToken('message', CTokenType::DirectiveMessage),
            new CToken('<a.h>', CTokenType::HeaderName),
            new CToken("\\\n", CTokenType::LineContinuation),
            new CToken('"s"', CTokenType::String),
            new CToken('1', CTokenType::Number),
            new CToken('true', CTokenType::BooleanLiteral),
            new CToken('NULL', CTokenType::NullLiteral),
            new CToken('+', CTokenType::Operator),
            new CToken('@', CTokenType::Unknown),
        ];

        $scopes = array_map(
            static fn(ParsedToken $token): Scope => $token->getScope(),
            (new CSemanticParser(CDialect::Cpp))->parse($tokens)->getTokens(),
        );

        self::assertSame([
            Scope::Comment,
            Scope::CommentDocblock,
            Scope::Keyword,
            Scope::String,
            Scope::String,
            Scope::Punctuation,
            Scope::String,
            Scope::Number,
            Scope::Boolean,
            Scope::Null,
            Scope::Operator,
            Scope::Punctuation,
        ], $scopes);
    }

    public function testParsesAnEmptyTokenList(): void
    {
        self::assertTrue((new CSemanticParser())->parse([])->isEmpty());
    }
}
