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

namespace Alto\Code\Highlight\Tests\Unit\Language\Kotlin;

use Alto\Code\Highlight\Language\Kotlin\KotlinLexer;
use Alto\Code\Highlight\Language\Kotlin\KotlinSemanticParser;
use Alto\Code\Highlight\Language\Kotlin\KotlinState;
use Alto\Code\Highlight\Language\Kotlin\KotlinToken;
use Alto\Code\Highlight\Language\Kotlin\KotlinTokenType;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(KotlinSemanticParser::class)]
#[CoversClass(KotlinState::class)]
final class KotlinSemanticParserTest extends TestCase
{
    public function testEmptyTokenListProducesEmptyStream(): void
    {
        self::assertCount(0, (new KotlinSemanticParser())->parse([]));
    }

    public function testHandBuiltTokensKeepTheirText(): void
    {
        $stream = (new KotlinSemanticParser())->parse([
            new KotlinToken('val', KotlinTokenType::Keyword),
            new KotlinToken(' ', KotlinTokenType::Whitespace),
            new KotlinToken('x', KotlinTokenType::Identifier),
        ]);

        self::assertSame('val x', $stream->toString());
        self::assertSame(Scope::Variable, $stream->getTokens()[2]->getScope());
    }

    /**
     * @param list<array{string, Scope}> $expected
     */
    #[DataProvider('scopeProvider')]
    public function testAssignsScopes(string $code, array $expected): void
    {
        $scopes = $this->scopes($code);

        foreach ($expected as [$text, $scope]) {
            self::assertArrayHasKey($text, $scopes, sprintf('Token "%s" not found in: %s', $text, $code));
            self::assertSame($scope, $scopes[$text], sprintf('Unexpected scope for "%s" in: %s', $text, $code));
        }
    }

    /**
     * Each case names distinct tokens so a text maps to a single scope.
     *
     * @return iterable<string, array{string, list<array{string, Scope}>}>
     */
    public static function scopeProvider(): iterable
    {
        yield 'keyword groups' => ['package p; class C; if (a is B) return', [
            ['package', Scope::KeywordDeclaration],
            ['class', Scope::KeywordDeclaration],
            ['if', Scope::KeywordControl],
            ['is', Scope::KeywordOperator],
            ['return', Scope::KeywordControl],
        ]];

        yield 'reserved keyword without group' => ['typeof', [['typeof', Scope::Keyword]]];

        yield 'receiver keywords' => ['this.a + super.b', [
            ['this', Scope::VariableThis],
            ['super', Scope::VariableThis],
            ['a', Scope::VariableProperty],
        ]];

        yield 'class literal' => ['User::class', [['class', Scope::Keyword], ['User', Scope::TypeReference]]];

        yield 'function definition with receiver and type parameters' => ['fun <T> List<T>.second(): T', [
            ['List', Scope::TypeReference],
            ['second', Scope::FunctionDefinition],
        ]];

        yield 'anonymous function parameters' => ['val f = fun(x: Int) = x', [
            ['f', Scope::Variable],
            ['x', Scope::VariableParameter],
        ]];

        yield 'extension property receiver' => ['val String?.orEmpty: String', [
            ['String', Scope::BuiltInType],
            ['orEmpty', Scope::Variable],
        ]];

        yield 'constant declaration and use' => ['const val MAX_SIZE = LIMIT', [
            ['MAX_SIZE', Scope::Constant],
            ['LIMIT', Scope::Constant],
        ]];

        yield 'destructuring declaration' => ['val (left, right) = pair', [
            ['left', Scope::Variable],
            ['right', Scope::Variable],
        ]];

        yield 'named arguments' => ['call(first = 1, second = 2)', [
            ['call', Scope::FunctionCall],
            ['first', Scope::VariableParameter],
            ['second', Scope::VariableParameter],
        ]];

        yield 'assignment inside a group is not a named argument' => ['(total = 1)', [['total', Scope::Variable]]];

        yield 'callable references' => ['::helper; Type::member', [
            ['helper', Scope::FunctionCall],
            ['member', Scope::FunctionCall],
            ['Type', Scope::TypeReference],
        ]];

        yield 'type contexts' => ['x as Foo; y as? Bar; z !is Baz; w is dynamic', [
            ['Foo', Scope::TypeReference],
            ['Bar', Scope::TypeReference],
            ['Baz', Scope::TypeReference],
            ['dynamic', Scope::BuiltInType],
        ]];

        yield 'qualified type after a colon' => ['val f: java.io.File', [
            ['java', Scope::NamespaceName],
            ['io', Scope::NamespaceName],
            ['File', Scope::TypeReference],
        ]];

        yield 'qualified supertype' => ['class A : java.io.Closeable', [
            ['java', Scope::NamespaceName],
            ['Closeable', Scope::TypeReference],
        ]];

        yield 'builtin and user functions' => ['println(listOf(1)); obj.let { }; custom()', [
            ['println', Scope::FunctionBuiltin],
            ['listOf', Scope::FunctionBuiltin],
            ['let', Scope::FunctionCall],
            ['custom', Scope::FunctionCall],
        ]];

        yield 'trailing lambda call' => ['items.forEach { }', [['forEach', Scope::FunctionCall]]];

        yield 'brace on the next line is not a trailing lambda' => ["val block = run\n{ }", [['run', Scope::Variable]]];

        yield 'generic calls' => ['emptyMap<String, Int>(); build<(Int) -> Unit>()', [
            ['emptyMap', Scope::FunctionBuiltin],
            ['build', Scope::FunctionCall],
        ]];

        yield 'comparison is not a generic call' => ['if (alpha < beta) gamma', [
            ['alpha', Scope::Variable],
            ['beta', Scope::Variable],
        ]];

        yield 'comparison with a literal is not a generic call' => ['delta < 1', [['delta', Scope::Variable]]];

        yield 'unterminated type arguments' => ['epsilon<Zeta', [['epsilon', Scope::Variable]]];

        yield 'type arguments not followed by a call' => ['eta<Theta> + 1', [['eta', Scope::Variable]]];

        yield 'infix calls' => ['a to b; 1 until 9; "s" shl 2', [
            ['to', Scope::FunctionCall],
            ['until', Scope::FunctionCall],
            ['shl', Scope::FunctionCall],
        ]];

        yield 'infix requires an operand on both sides' => ["first second\nthird", [
            ['second', Scope::Variable],
            ['third', Scope::Variable],
        ]];

        yield 'template identifiers are not infix operands' => ['"$name" alpha', [['alpha', Scope::Variable]]];

        yield 'implicit lambda parameter' => ['list.map { it.size }', [
            ['it', Scope::VariableParameter],
            ['size', Scope::VariableProperty],
        ]];

        yield 'lambda parameters with types and destructuring' => ['f { (k, v): Pair<A, B>, idx: Int -> k }', [
            ['k', Scope::VariableParameter],
            ['v', Scope::VariableParameter],
            ['idx', Scope::VariableParameter],
            ['Pair', Scope::TypeReference],
        ]];

        yield 'lambda scan stops at keywords' => ['run { if (a) b -> c }', [['a', Scope::Variable]]];

        yield 'lambda scan stops at unbalanced parenthesis' => ['g { m) -> n }', [['m', Scope::Variable]]];

        yield 'lambda scan stops at other operators' => ['h { p + q }', [['p', Scope::Variable]]];

        yield 'when body is not a lambda' => ['when { flag -> 1 }', [['flag', Scope::Variable]]];

        yield 'case constants and uppercase names' => ['Color.RED; Outer.Inner; MAX', [
            ['Color', Scope::TypeReference],
            ['RED', Scope::Constant],
            ['Inner', Scope::TypeReference],
            ['MAX', Scope::Constant],
        ]];

        yield 'enum entries' => ['enum class E { @Ann ONE, TWO(2), THREE { }; val x = ONE }', [
            ['TWO', Scope::EnumCase],
            ['THREE', Scope::EnumCase],
            ['x', Scope::VariableProperty],
        ]];

        yield 'class body properties and primary constructor' => ['class P(val a: Int, b: Int) { val c = 1; fun f() { val d = 2 } }', [
            ['a', Scope::VariableProperty],
            ['b', Scope::VariableParameter],
            ['c', Scope::VariableProperty],
            ['d', Scope::Variable],
        ]];

        yield 'generic class primary constructor' => ['class Box<T : Any>(val item: T)', [['item', Scope::VariableProperty]]];

        yield 'class header ends at line end' => ["class Empty\nval top = 1", [['top', Scope::Variable]]];

        yield 'supertype list may continue on the next line' => ["class Q :\n    Base {\n    val inner = 1\n}", [
            ['Base', Scope::TypeReference],
            ['inner', Scope::VariableProperty],
        ]];

        yield 'supertype call arguments' => ['class R : Base(arg)', [['arg', Scope::Variable]]];

        yield 'delegation' => ['class D(i: I) : I by i; val lazyValue by lazy { 1 }', [
            ['by', Scope::KeywordOperator],
            ['lazy', Scope::FunctionBuiltin],
        ]];

        yield 'by as a name' => ['val total = by + 1', [['by', Scope::Variable]]];

        yield 'where clause' => ['fun <T> f() where T : Any {}', [['where', Scope::Keyword]]];

        yield 'where as a name' => ['where + 1', [['where', Scope::Variable]]];

        yield 'init as a name' => ['init + 1; init { }', [['init', Scope::Variable]]];

        yield 'init block' => ['class I { init { } }', [['init', Scope::KeywordDeclaration]]];

        yield 'secondary constructor' => ['constructor(x: Int) : this(x)', [
            ['constructor', Scope::KeywordDeclaration],
            ['x', Scope::VariableParameter],
        ]];

        yield 'constructor as a name' => ['constructor + 1', [['constructor', Scope::Variable]]];

        yield 'catch and finally' => ['try { } catch (e: E) { } finally { }', [
            ['catch', Scope::KeywordControl],
            ['finally', Scope::KeywordControl],
            ['e', Scope::VariableParameter],
        ]];

        yield 'catch and finally as names' => ['catch(1); finally { }', [
            ['catch', Scope::FunctionCall],
            ['finally', Scope::FunctionCall],
        ]];

        yield 'import as a name' => ['val n = import', [['import', Scope::Variable]]];

        yield 'import path ends at a semicolon' => ['import a.b; val c = 1', [
            ['a', Scope::NamespaceName],
            ['c', Scope::Variable],
        ]];

        yield 'modifiers before declarations and annotations' => ['private inline @Ann fun f() {}', [
            ['private', Scope::StorageModifier],
            ['inline', Scope::StorageModifier],
        ]];

        yield 'modifiers before names' => ['fun f(vararg xs: Int, crossinline cb: () -> Unit)', [
            ['vararg', Scope::StorageModifier],
            ['crossinline', Scope::StorageModifier],
        ]];

        yield 'suspend function type' => ['val s: suspend () -> Unit', [['suspend', Scope::StorageModifier]]];

        yield 'modifier words used as names' => ["open(file)\nval z = data\nprivate", [
            ['open', Scope::FunctionCall],
            ['data', Scope::Variable],
            ['private', Scope::Variable],
        ]];

        yield 'modifier followed by an unrelated keyword' => ['override if', [['override', Scope::Variable]]];

        yield 'modifier followed by a string' => ['public "x"', [['public', Scope::Variable]]];

        yield 'accessors' => ["val a: Int\n    get() = 1\nvar b = 0\n    private set(value) { field = value }", [
            ['get', Scope::KeywordDeclaration],
            ['set', Scope::KeywordDeclaration],
            ['value', Scope::VariableParameter],
        ]];

        yield 'getter on the declaration line' => ['val size: Int get() = 0', [['get', Scope::KeywordDeclaration]]];

        yield 'get and set calls' => ["get(0)\nset(a, b)\nfoo.get(1)", [
            ['get', Scope::FunctionCall],
            ['set', Scope::FunctionCall],
        ]];

        yield 'accessor followed by other tokens' => ['private get x', [['get', Scope::Variable]]];

        yield 'get after a property initializer is a call' => ['val n = get()', [['get', Scope::FunctionCall]]];

        yield 'labels' => ['outer@ for (i in xs) break@outer', [
            ['outer@', Scope::Keyword],
            ['@outer', Scope::Keyword],
        ]];

        yield 'labeled lambda' => ['xs.forEach lit@{ return@lit }', [['forEach', Scope::FunctionCall]]];

        yield 'template parts' => ['"a $this $it ${b}"', [
            ['$', Scope::StringTemplateExpression],
            ['this', Scope::VariableThis],
            ['it', Scope::VariableParameter],
            ['${', Scope::StringTemplateExpression],
            ['b', Scope::Variable],
        ]];

        yield 'literals and comments' => ["'c' 1.5f true null // note\n/** doc */", [
            ["'c'", Scope::String],
            ['1.5f', Scope::Number],
            ['true', Scope::Boolean],
            ['null', Scope::Null],
            ['// note', Scope::Comment],
            ['/** doc */', Scope::CommentDocblock],
        ]];

        yield 'object declaration recovers from unexpected tokens' => ['object , Name', [['Name', Scope::TypeReference]]];
    }

    public function testUnbalancedClosingTokensDoNotFail(): void
    {
        $scopes = $this->scopes(') } ] val x = 1 }');

        self::assertSame(Scope::Variable, $scopes['x']);
    }

    public function testEndOfInputAfterModifierAndIdentifier(): void
    {
        $scopes = $this->scopes('private set');

        self::assertSame(Scope::StorageModifier, $scopes['private']);
        self::assertSame(Scope::KeywordDeclaration, $scopes['set']);
        self::assertSame(Scope::Variable, $this->scopes('alpha')['alpha']);
    }

    /**
     * @return array<string, Scope> First scope assigned to each token text, whitespace excluded
     */
    private function scopes(string $code): array
    {
        $stream = (new KotlinSemanticParser())->parse((new KotlinLexer())->tokenize($code));
        $scopes = [];

        foreach ($stream->getTokens() as $token) {
            if (Scope::Whitespace !== $token->getScope()) {
                $scopes[$token->getText()] ??= $token->getScope();
            }
        }

        self::assertSame($code, implode('', array_map(
            static fn(ParsedToken $token): string => $token->getText(),
            $stream->getTokens(),
        )));

        return $scopes;
    }
}
