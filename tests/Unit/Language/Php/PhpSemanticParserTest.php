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

namespace Alto\Code\Highlight\Tests\Unit\Language\Php;

use Alto\Code\Highlight\Language\Php\PhpLexer;
use Alto\Code\Highlight\Language\Php\PhpSemanticParser;
use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\Tests\TestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(PhpSemanticParser::class)]
final class PhpSemanticParserTest extends TestCase
{
    private PhpLexer $lexer;

    private PhpSemanticParser $parser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->lexer = new PhpLexer();
        $this->parser = new PhpSemanticParser();
    }

    public function testAssignsScopesToTokens(): void
    {
        $stream = $this->parse('<?php echo "hello";');

        self::assertGreaterThan(0, $stream->count());
        self::assertFalse($stream->isEmpty());
    }

    #[DataProvider('scopeProvider')]
    public function testDetectsExpectedScope(string $code, Scope $scope, ?callable $filter = null): void
    {
        $stream = $this->parse($code);

        self::assertTrue(
            $this->streamContainsScope($stream, $scope, $filter),
            sprintf('Failed asserting that scope %s exists for code: %s', $scope->value, $code),
        );
    }

    /**
     * @return array<string, array{string, Scope, (callable|null)}>
     */
    public static function scopeProvider(): array
    {
        return [
            'whitespace' => ['<?php  ', Scope::Whitespace, null],
            'comment' => ['<?php // comment', Scope::Comment, null],
            'docblock' => ['<?php /** docblock */', Scope::CommentDocblock, null],
            'string' => ['<?php "string";', Scope::String, null],
            'number' => ['<?php 42;', Scope::Number, null],
            'variable' => ['<?php $var;', Scope::Variable, null],
            'this variable' => ['<?php $this;', Scope::VariableThis, null],
            'function parameter' => ['<?php function test($param) {}', Scope::VariableParameter, null],
            'class definition' => ['<?php class MyClass {}', Scope::TypeDefinition, static fn(ParsedToken $token) => 'MyClass' === $token->getText()],
            'function definition' => ['<?php function myFunc() {}', Scope::FunctionDefinition, static fn(ParsedToken $token) => 'myFunc' === $token->getText()],
            'trait definition' => ['<?php trait MyTrait {}', Scope::TypeDefinition, null],
            'interface definition' => ['<?php interface MyInterface {}', Scope::TypeDefinition, null],
            'enum definition' => ['<?php enum Status {}', Scope::TypeDefinition, null],
            'method definition in class' => ['<?php class A { public function foo() {} }', Scope::FunctionDefinition, static fn(ParsedToken $token) => 'foo' === $token->getText()],
            'if control keyword' => ['<?php if (true) {}', Scope::KeywordControl, static fn(ParsedToken $token) => 'if' === $token->getText()],
            'while control keyword' => ['<?php while (true) {}', Scope::KeywordControl, static fn(ParsedToken $token) => 'while' === $token->getText()],
            'for control keyword' => ['<?php for (;;) {}', Scope::KeywordControl, static fn(ParsedToken $token) => 'for' === $token->getText()],
            'foreach control keyword' => ['<?php foreach ([1] as $v) {}', Scope::KeywordControl, static fn(ParsedToken $token) => 'foreach' === $token->getText()],
            'return keyword' => ['<?php function f() { return 1; }', Scope::KeywordControl, static fn(ParsedToken $token) => 'return' === $token->getText()],
            'new operator keyword' => ['<?php new MyClass();', Scope::KeywordOperator, static fn(ParsedToken $token) => 'new' === $token->getText()],
            'function call' => ['<?php strlen("test");', Scope::FunctionCall, static fn(ParsedToken $token) => 'strlen' === $token->getText()],
            'user function call' => ['<?php myFunc();', Scope::FunctionCall, static fn(ParsedToken $token) => 'myFunc' === $token->getText()],
            'magic constant __CLASS__' => ['<?php __CLASS__;', Scope::BuiltInConstant, null],
            'magic constant __DIR__' => ['<?php __DIR__;', Scope::BuiltInConstant, null],
            'instanceof operator' => ['<?php $x instanceof MyClass;', Scope::KeywordOperator, static fn(ParsedToken $token) => 'instanceof' === $token->getText()],
            'null constant' => ['<?php null;', Scope::Null, null],
            'true constant' => ['<?php true;', Scope::Boolean, null],
            'false constant' => ['<?php false;', Scope::Boolean, null],
        ];
    }

    #[DataProvider('keywordProvider')]
    public function testClassifiesKeyword(string $code, string $keyword, Scope $scope): void
    {
        $matches = array_values(array_filter(
            $this->parse($code)->getTokens(),
            static fn(ParsedToken $token): bool => $keyword === $token->getText(),
        ));

        self::assertNotSame([], $matches, sprintf('Token "%s" not found in: %s', $keyword, $code));
        self::assertSame($scope, $matches[0]->getScope(), sprintf('Scope of "%s" in: %s', $keyword, $code));
    }

    /**
     * @return array<string, array{string, string, Scope}>
     */
    public static function keywordProvider(): array
    {
        return [
            'open tag' => ["<?php\necho 1;", "<?php\n", Scope::Meta],
            'open tag with echo' => ['<?= $a ?>', '<?=', Scope::Meta],
            'close tag' => ['<?php echo 1; ?>', '?>', Scope::Meta],
            'declare' => ['<?php declare(strict_types=1);', 'declare', Scope::KeywordDeclaration],
            'enddeclare' => ['<?php declare(ticks=1): enddeclare;', 'enddeclare', Scope::KeywordDeclaration],
            'use import' => ['<?php use Foo\\Bar;', 'use', Scope::KeywordDeclaration],
            'use in closure' => ['<?php function () use ($a) {};', 'use', Scope::KeywordDeclaration],
            'use trait' => ['<?php class A { use T; }', 'use', Scope::KeywordDeclaration],
            'fn' => ['<?php $f = fn($x) => $x;', 'fn', Scope::KeywordDeclaration],
            'global' => ['<?php function f() { global $x; }', 'global', Scope::KeywordDeclaration],
            'as in use' => ['<?php use Foo\\Bar as Baz;', 'as', Scope::Keyword],
            'as in foreach' => ['<?php foreach ($a as $v) {}', 'as', Scope::Keyword],
            'insteadof' => ['<?php class A { use T, U { T::a insteadof U; } }', 'insteadof', Scope::Keyword],
            'array' => ['<?php $a = array(1, 2);', 'array', Scope::Keyword],
            'list' => ['<?php list($a, $b) = $c;', 'list', Scope::Keyword],
            'isset' => ['<?php isset($a);', 'isset', Scope::Keyword],
            'unset' => ['<?php unset($a);', 'unset', Scope::Keyword],
            'empty' => ['<?php empty($a);', 'empty', Scope::Keyword],
            'eval' => ['<?php eval($code);', 'eval', Scope::Keyword],
            'halt compiler' => ['<?php __halt_compiler();', '__halt_compiler', Scope::Keyword],
            'endif' => ['<?php if ($a): endif;', 'endif', Scope::KeywordControl],
            'endwhile' => ['<?php while ($a): endwhile;', 'endwhile', Scope::KeywordControl],
            'endfor' => ['<?php for (;;): endfor;', 'endfor', Scope::KeywordControl],
            'endforeach' => ['<?php foreach ($a as $v): endforeach;', 'endforeach', Scope::KeywordControl],
            'endswitch' => ['<?php switch ($a): endswitch;', 'endswitch', Scope::KeywordControl],
            'default in switch' => ['<?php switch ($a) { default: break; }', 'default', Scope::KeywordControl],
            'default in match' => ['<?php match ($a) { default => 1 };', 'default', Scope::KeywordControl],
            'goto' => ['<?php goto end;', 'goto', Scope::KeywordControl],
            'yield from' => ['<?php function g() { yield from h(); }', 'yield from', Scope::KeywordControl],
            'exit' => ['<?php exit(1);', 'exit', Scope::KeywordControl],
            'die' => ["<?php die('x');", 'die', Scope::KeywordControl],
            'and' => ['<?php $a and $b;', 'and', Scope::KeywordOperator],
            'or' => ['<?php $a or $b;', 'or', Scope::KeywordOperator],
            'xor' => ['<?php $a xor $b;', 'xor', Scope::KeywordOperator],
            'var' => ['<?php class A { var $v; }', 'var', Scope::StorageModifier],
            'asymmetric visibility modifier' => ['<?php class A { public private(set) int $v; }', 'private', Scope::StorageModifier],
            'asymmetric visibility hook' => ['<?php class A { public private(set) int $v; }', 'set', Scope::StorageModifier],
            'property magic constant' => ['<?php echo __PROPERTY__;', '__PROPERTY__', Scope::BuiltInConstant],
            'uppercase keyword' => ['<?php ECHO 1; DECLARE(ticks=1);', 'DECLARE', Scope::KeywordDeclaration],
        ];
    }

    private function parse(string $code): ParsedStream
    {
        $tokens = $this->lexer->tokenize($code);

        return $this->parser->parse($tokens);
    }
}
