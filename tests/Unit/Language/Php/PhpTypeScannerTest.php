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
use Alto\Code\Highlight\Language\Php\PhpTypeScanner;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(PhpTypeScanner::class)]
final class PhpTypeScannerTest extends TestCase
{
    /**
     * @param list<array{string, Scope}> $expected
     */
    #[DataProvider('typeProvider')]
    public function testFindsTypeNames(string $code, array $expected): void
    {
        self::assertSame($expected, $this->scan($code));
    }

    /**
     * @return array<string, array{string, list<array{string, Scope}>}>
     */
    public static function typeProvider(): array
    {
        return [
            'no type' => ['<?php $a = FOO | $b; echo Bar::BAZ;', []],
            'untyped parameters' => ['<?php function f($a, &$b, ...$c) {}', []],
            'parameter types' => ['<?php function f(int $a, ?Foo $b, A|B $c, A&B &$d) {}', [
                ['int', Scope::BuiltInType],
                ['Foo', Scope::TypeReference],
                ['A', Scope::TypeReference],
                ['B', Scope::TypeReference],
                ['A', Scope::TypeReference],
                ['B', Scope::TypeReference],
            ]],
            'disjunctive normal form' => ['<?php function f((A&B)|null $a): (A&B)|C {}', [
                ['A', Scope::TypeReference],
                ['B', Scope::TypeReference],
                ['null', Scope::BuiltInType],
                ['A', Scope::TypeReference],
                ['B', Scope::TypeReference],
                ['C', Scope::TypeReference],
            ]],
            'attributes and comments before a parameter' => ['<?php function f(#[A([1])] /* c */ int $a) {}', [
                ['int', Scope::BuiltInType],
            ]],
            'default values' => ['<?php function f(int $a = FOO, $b = [X, Y], $c = new D(E)) {}', [
                ['int', Scope::BuiltInType],
            ]],
            'by-reference function' => ['<?php function &f(): array {}', [
                ['array', Scope::BuiltInType],
            ]],
            'reserved word as method name' => ['<?php class A { public function list(): iterable {} }', [
                ['iterable', Scope::BuiltInType],
            ]],
            'closure use clause' => ['<?php function () use ($a, &$b): ?Foo {};', [
                ['Foo', Scope::TypeReference],
            ]],
            'arrow function' => ['<?php fn(int $a): int => $a;', [
                ['int', Scope::BuiltInType],
                ['int', Scope::BuiltInType],
            ]],
            'function import' => ['<?php use function strlen;', []],
            'properties' => ['<?php class A { public int $a; protected static ?\Foo $b = null; var $c; public static function f() {} }', [
                ['int', Scope::BuiltInType],
                ['\Foo', Scope::TypeReference],
            ]],
            'asymmetric visibility' => ['<?php class A { public private(set) Foo $a; }', [
                ['Foo', Scope::TypeReference],
            ]],
            'class constants' => ['<?php class A { const string B = "b"; const C = 1, D = 2; final public const ?int E = null; }', [
                ['string', Scope::BuiltInType],
                ['int', Scope::BuiltInType],
            ]],
            'promoted parameters' => ['<?php class A { function __construct(private readonly Foo $a) {} }', [
                ['Foo', Scope::TypeReference],
            ]],
            'method bodies are not class bodies' => ['<?php class A { function f() { static $a; } }', []],
            'anonymous class' => ['<?php $a = new class extends B implements C { public D $d; };', [
                ['B', Scope::TypeReference],
                ['C', Scope::TypeReference],
                ['D', Scope::TypeReference],
            ]],
            'class constant fetch is not a declaration' => ['<?php $a = Foo::class; function f() { static $b; }', []],
            'heritage lists' => ['<?php interface I extends J, \K {} class A extends B implements I, J {}', [
                ['J', Scope::TypeReference],
                ['\K', Scope::TypeReference],
                ['B', Scope::TypeReference],
                ['I', Scope::TypeReference],
                ['J', Scope::TypeReference],
            ]],
            'enum backing type' => ['<?php enum Suit: string { case A = "a"; }', [
                ['string', Scope::BuiltInType],
            ]],
            'catch' => ['<?php try {} catch (\A|B $e) {} catch (C) {}', [
                ['\A', Scope::TypeReference],
                ['B', Scope::TypeReference],
                ['C', Scope::TypeReference],
            ]],
            'instanceof' => ['<?php $a instanceof Foo; $a instanceof static; $a instanceof $b;', [
                ['Foo', Scope::TypeReference],
                ['static', Scope::BuiltInType],
            ]],
            'interpolation braces' => ['<?php class A { function f() { return "{$a} ${b}"; } public int $c; }', [
                ['int', Scope::BuiltInType],
            ]],
            'builtin types ignore case' => ['<?php function f(INT $a): Self {}', [
                ['INT', Scope::BuiltInType],
                ['Self', Scope::BuiltInType],
            ]],
            'incomplete type group' => ['<?php function f((A&B $a) {}', []],
            'empty type group' => ['<?php function f(() $a) {}', []],
            'unterminated parameter list' => ['<?php function f(int $a', [
                ['int', Scope::BuiltInType],
            ]],
            'unterminated function' => ['<?php function', []],
        ];
    }

    public function testReturnsTokenIndexes(): void
    {
        $tokens = (new PhpLexer())->tokenize('<?php function f(int $a) {}');

        self::assertSame([5 => Scope::BuiltInType], (new PhpTypeScanner())->scan($tokens));
        self::assertSame('int', $tokens[5]->text);
    }

    public function testScansEachStreamIndependently(): void
    {
        $scanner = new PhpTypeScanner();
        $lexer = new PhpLexer();

        self::assertNotSame([], $scanner->scan($lexer->tokenize('<?php class A { public int $a; ')));
        self::assertSame([], $scanner->scan($lexer->tokenize('<?php public int $b;')));
    }

    /**
     * @return list<array{string, Scope}>
     */
    private function scan(string $code): array
    {
        $tokens = (new PhpLexer())->tokenize($code);
        $scopes = (new PhpTypeScanner())->scan($tokens);
        ksort($scopes);
        $found = [];

        foreach ($scopes as $index => $scope) {
            $found[] = [$tokens[$index]->text, $scope];
        }

        return $found;
    }
}
