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

use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Language\PhpLanguage;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(PhpLanguage::class)]
final class PhpLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new PhpLanguage();
    }

    public function testOpenTagDeclareUseAndAliasTokens(): void
    {
        $code = <<<'PHP'
        <?php
        declare(strict_types=1);
        use Foo\Bar as Baz;
        $list = array(1, 2);
        PHP;

        $this->assertSemanticTokens(
            $code,
            [
                ["<?php\n", Scope::Meta],
                ['declare', Scope::KeywordDeclaration],
                ['(', Scope::Punctuation],
                ['strict_types', Scope::Constant],
                ['=', Scope::Operator],
                ['1', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['use', Scope::KeywordDeclaration],
                ['Foo\\Bar', Scope::Constant],
                ['as', Scope::Keyword],
                ['Baz', Scope::Constant],
                [';', Scope::Punctuation],
                ['$list', Scope::Variable],
                ['=', Scope::Operator],
                ['array', Scope::Keyword],
                ['(', Scope::Punctuation],
                ['1', Scope::Number],
                [',', Scope::Punctuation],
                ['2', Scope::Number],
                [')', Scope::Punctuation],
                [';', Scope::Punctuation],
            ],
        );
    }

    public function testTemplateTagsUseTheMetaScope(): void
    {
        $this->assertSemanticTokens(
            "<?php echo 1; ?>\n<p><?= \$title ?></p>\n",
            [
                ['<?php ', Scope::Meta],
                ['echo', Scope::KeywordControl],
                ['1', Scope::Number],
                [';', Scope::Punctuation],
                ["?>\n", Scope::Meta],
                ['<p>', Scope::Punctuation],
                ['<?=', Scope::Meta],
                ['$title', Scope::Variable],
                ['?>', Scope::Meta],
                ["</p>\n", Scope::Punctuation],
            ],
        );
    }

    public function testNamespaceTypeDefinitionAndBuiltinConstantTokens(): void
    {
        $code = <<<'PHP'
        <?php
        namespace App\Demo;
        
        class Runner
        {
            function boot(): void
            {
                $path = __DIR__;
            }
        }
        PHP;

        $this->assertSemanticTokens(
            $code,
            [
                ["<?php\n", Scope::Meta],
                ['namespace', Scope::KeywordDeclaration],
                ['App\\Demo', Scope::NamespaceName],
                [';', Scope::Punctuation],
                ['class', Scope::KeywordDeclaration],
                ['Runner', Scope::TypeDefinition],
                ['{', Scope::Punctuation],
                ['function', Scope::KeywordDeclaration],
                ['boot', Scope::FunctionDefinition],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [':', Scope::Punctuation],
                ['void', Scope::BuiltInType],
                ['{', Scope::Punctuation],
                ['$path', Scope::Variable],
                ['=', Scope::Operator],
                ['__DIR__', Scope::BuiltInConstant],
                [';', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testParameterAndReturnTypes(): void
    {
        $this->assertSemanticTokens(
            'function f(string $name, ?Foo $foo, int|null $id, A&B $both, (A&B)|null $dnf, \\Bar\\Baz ...$rest): static {}',
            [
                ['function', Scope::KeywordDeclaration],
                ['f', Scope::FunctionDefinition],
                ['(', Scope::Punctuation],
                ['string', Scope::BuiltInType],
                ['$name', Scope::VariableParameter],
                [',', Scope::Punctuation],
                ['?', Scope::Punctuation],
                ['Foo', Scope::TypeReference],
                ['$foo', Scope::VariableParameter],
                [',', Scope::Punctuation],
                ['int', Scope::BuiltInType],
                ['|', Scope::Operator],
                ['null', Scope::BuiltInType],
                ['$id', Scope::VariableParameter],
                [',', Scope::Punctuation],
                ['A', Scope::TypeReference],
                ['&', Scope::Operator],
                ['B', Scope::TypeReference],
                ['$both', Scope::VariableParameter],
                [',', Scope::Punctuation],
                ['(', Scope::Punctuation],
                ['A', Scope::TypeReference],
                ['&', Scope::Operator],
                ['B', Scope::TypeReference],
                [')', Scope::Punctuation],
                ['|', Scope::Operator],
                ['null', Scope::BuiltInType],
                ['$dnf', Scope::VariableParameter],
                [',', Scope::Punctuation],
                ['\\Bar\\Baz', Scope::TypeReference],
                ['...', Scope::Punctuation],
                ['$rest', Scope::VariableParameter],
                [')', Scope::Punctuation],
                [':', Scope::Punctuation],
                ['static', Scope::BuiltInType],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testAttributesNameTheirClass(): void
    {
        $this->assertSemanticTokens(
            "#[Route('/x', methods: ['GET']), \\Attribute(\\Attribute::TARGET_CLASS)]\nfinal class A { public function __construct(#[SensitiveParameter] private string \$p) {} }",
            [
                ['#[', Scope::Punctuation],
                ['Route', Scope::TypeReference],
                ['(', Scope::Punctuation],
                ["'/x'", Scope::String],
                [',', Scope::Punctuation],
                ['methods', Scope::VariableParameter],
                [':', Scope::Punctuation],
                ['[', Scope::Punctuation],
                ["'GET'", Scope::String],
                [']', Scope::Punctuation],
                [')', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['\\Attribute', Scope::TypeReference],
                ['(', Scope::Punctuation],
                ['\\Attribute', Scope::TypeReference],
                ['::', Scope::Operator],
                ['TARGET_CLASS', Scope::Constant],
                [')', Scope::Punctuation],
                [']', Scope::Punctuation],
                ['final', Scope::StorageModifier],
                ['class', Scope::KeywordDeclaration],
                ['A', Scope::TypeDefinition],
                ['{', Scope::Punctuation],
                ['public', Scope::StorageModifier],
                ['function', Scope::KeywordDeclaration],
                ['__construct', Scope::FunctionDefinition],
                ['(', Scope::Punctuation],
                ['#[', Scope::Punctuation],
                ['SensitiveParameter', Scope::TypeReference],
                [']', Scope::Punctuation],
                ['private', Scope::StorageModifier],
                ['string', Scope::BuiltInType],
                ['$p', Scope::VariableParameter],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testNamedArgumentsAreParameters(): void
    {
        $this->assertSemanticTokens('foo(a: $b ? C : D); switch ($x) { case E: break; }', [
            ['foo', Scope::FunctionCall],
            ['(', Scope::Punctuation],
            ['a', Scope::VariableParameter],
            [':', Scope::Punctuation],
            ['$b', Scope::Variable],
            ['?', Scope::Punctuation],
            ['C', Scope::Constant],
            [':', Scope::Punctuation],
            ['D', Scope::Constant],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['switch', Scope::KeywordControl],
            ['(', Scope::Punctuation],
            ['$x', Scope::Variable],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['case', Scope::KeywordControl],
            ['E', Scope::Constant],
            [':', Scope::Punctuation],
            ['break', Scope::KeywordControl],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
        ]);
    }

    public function testVariablesAfterAFunctionBodyAreNotParameters(): void
    {
        $this->assertSemanticTokens('function f($p) {} $s = 1; interface I { function g($q); } $t = 2;', [
            ['function', Scope::KeywordDeclaration],
            ['f', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['$p', Scope::VariableParameter],
            [')', Scope::Punctuation],
            ['{', Scope::Punctuation],
            ['}', Scope::Punctuation],
            ['$s', Scope::Variable],
            ['=', Scope::Operator],
            ['1', Scope::Number],
            [';', Scope::Punctuation],
            ['interface', Scope::KeywordDeclaration],
            ['I', Scope::TypeDefinition],
            ['{', Scope::Punctuation],
            ['function', Scope::KeywordDeclaration],
            ['g', Scope::FunctionDefinition],
            ['(', Scope::Punctuation],
            ['$q', Scope::VariableParameter],
            [')', Scope::Punctuation],
            [';', Scope::Punctuation],
            ['}', Scope::Punctuation],
            ['$t', Scope::Variable],
            ['=', Scope::Operator],
            ['2', Scope::Number],
            [';', Scope::Punctuation],
        ]);
    }

    public function testDefaultValuesAreNotTypes(): void
    {
        $this->assertSemanticTokens(
            'function f(bool $a = false, $b = null, int $c = FLAG_A | FLAG_B, Foo $d = new Foo(), $e = self::X) {}',
            [
                ['function', Scope::KeywordDeclaration],
                ['f', Scope::FunctionDefinition],
                ['(', Scope::Punctuation],
                ['bool', Scope::BuiltInType],
                ['$a', Scope::VariableParameter],
                ['=', Scope::Operator],
                ['false', Scope::Boolean],
                [',', Scope::Punctuation],
                ['$b', Scope::VariableParameter],
                ['=', Scope::Operator],
                ['null', Scope::Null],
                [',', Scope::Punctuation],
                ['int', Scope::BuiltInType],
                ['$c', Scope::VariableParameter],
                ['=', Scope::Operator],
                ['FLAG_A', Scope::Constant],
                ['|', Scope::Operator],
                ['FLAG_B', Scope::Constant],
                [',', Scope::Punctuation],
                ['Foo', Scope::TypeReference],
                ['$d', Scope::VariableParameter],
                ['=', Scope::Operator],
                ['new', Scope::KeywordOperator],
                ['Foo', Scope::TypeReference],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['$e', Scope::VariableParameter],
                ['=', Scope::Operator],
                ['self', Scope::TypeReference],
                ['::', Scope::Operator],
                ['X', Scope::Constant],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testPropertyConstantAndPromotedParameterTypes(): void
    {
        $code = <<<'PHP'
        class A
        {
            public const string NAME = 'a';
            const LIMIT = 1;
            protected ?Bar $bar = null;
            private static array $cache = [];
            public readonly int|float $y;
            public function __construct(private readonly string $name, public Bar&Baz $both) {}
        }
        PHP;

        $this->assertSemanticTokens(
            $code,
            [
                ['class', Scope::KeywordDeclaration],
                ['A', Scope::TypeDefinition],
                ['{', Scope::Punctuation],
                ['public', Scope::StorageModifier],
                ['const', Scope::KeywordDeclaration],
                ['string', Scope::BuiltInType],
                ['NAME', Scope::Constant],
                ['=', Scope::Operator],
                ["'a'", Scope::String],
                [';', Scope::Punctuation],
                ['const', Scope::KeywordDeclaration],
                ['LIMIT', Scope::Constant],
                ['=', Scope::Operator],
                ['1', Scope::Number],
                [';', Scope::Punctuation],
                ['protected', Scope::StorageModifier],
                ['?', Scope::Punctuation],
                ['Bar', Scope::TypeReference],
                ['$bar', Scope::Variable],
                ['=', Scope::Operator],
                ['null', Scope::Null],
                [';', Scope::Punctuation],
                ['private', Scope::StorageModifier],
                ['static', Scope::StorageModifier],
                ['array', Scope::BuiltInType],
                ['$cache', Scope::Variable],
                ['=', Scope::Operator],
                ['[', Scope::Punctuation],
                [']', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['public', Scope::StorageModifier],
                ['readonly', Scope::StorageModifier],
                ['int', Scope::BuiltInType],
                ['|', Scope::Operator],
                ['float', Scope::BuiltInType],
                ['$y', Scope::Variable],
                [';', Scope::Punctuation],
                ['public', Scope::StorageModifier],
                ['function', Scope::KeywordDeclaration],
                ['__construct', Scope::FunctionDefinition],
                ['(', Scope::Punctuation],
                ['private', Scope::StorageModifier],
                ['readonly', Scope::StorageModifier],
                ['string', Scope::BuiltInType],
                ['$name', Scope::VariableParameter],
                [',', Scope::Punctuation],
                ['public', Scope::StorageModifier],
                ['Bar', Scope::TypeReference],
                ['&', Scope::Operator],
                ['Baz', Scope::TypeReference],
                ['$both', Scope::VariableParameter],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    public function testClosureArrowFunctionAndAsymmetricPropertyTypes(): void
    {
        $this->assertScopesInOrder(
            '$f = function (int $a) use ($b): Foo {};',
            [
                ['int', Scope::BuiltInType],
                ['$a', Scope::VariableParameter],
                ['$b', Scope::VariableParameter],
                [':', Scope::Punctuation],
                ['Foo', Scope::TypeReference],
            ],
        );

        $this->assertScopesInOrder(
            '$g = static fn(?int $v): ?int => $v;',
            [
                ['?', Scope::Punctuation],
                ['int', Scope::BuiltInType],
                ['$v', Scope::Variable],
                [':', Scope::Punctuation],
                ['?', Scope::Punctuation],
                ['int', Scope::BuiltInType],
                ['=>', Scope::Operator],
                ['$v', Scope::Variable],
            ],
        );

        $this->assertScopesInOrder(
            'class A { public private(set) \\DateTimeImmutable $at; }',
            [
                ['\\DateTimeImmutable', Scope::TypeReference],
                ['$at', Scope::Variable],
            ],
        );
    }

    public function testCatchInstanceofHeritageAndEnumBackingTypes(): void
    {
        $code = <<<'PHP'
        interface I extends \Countable, Stringable {}
        enum Suit: string implements I {}
        try {} catch (\LogicException|TypeError $e) {} catch (Error) {}
        $ok = $x instanceof Foo || $x instanceof self;
        PHP;

        $this->assertSemanticTokens(
            $code,
            [
                ['interface', Scope::KeywordDeclaration],
                ['I', Scope::TypeDefinition],
                ['extends', Scope::Keyword],
                ['\\Countable', Scope::TypeReference],
                [',', Scope::Punctuation],
                ['Stringable', Scope::TypeReference],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['enum', Scope::KeywordDeclaration],
                ['Suit', Scope::TypeDefinition],
                [':', Scope::Punctuation],
                ['string', Scope::BuiltInType],
                ['implements', Scope::Keyword],
                ['I', Scope::TypeReference],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['try', Scope::KeywordControl],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['catch', Scope::KeywordControl],
                ['(', Scope::Punctuation],
                ['\\LogicException', Scope::TypeReference],
                ['|', Scope::Operator],
                ['TypeError', Scope::TypeReference],
                ['$e', Scope::Variable],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['catch', Scope::KeywordControl],
                ['(', Scope::Punctuation],
                ['Error', Scope::TypeReference],
                [')', Scope::Punctuation],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
                ['$ok', Scope::Variable],
                ['=', Scope::Operator],
                ['$x', Scope::Variable],
                ['instanceof', Scope::KeywordOperator],
                ['Foo', Scope::TypeReference],
                ['||', Scope::Operator],
                ['$x', Scope::Variable],
                ['instanceof', Scope::KeywordOperator],
                ['self', Scope::BuiltInType],
                [';', Scope::Punctuation],
            ],
        );
    }

    #[DataProvider('builtinTypeProvider')]
    public function testBuiltinParameterAndReturnTypes(string $type): void
    {
        $this->assertSemanticTokens(
            "function f({$type} \$a): {$type} {}",
            [
                ['function', Scope::KeywordDeclaration],
                ['f', Scope::FunctionDefinition],
                ['(', Scope::Punctuation],
                [$type, Scope::BuiltInType],
                ['$a', Scope::VariableParameter],
                [')', Scope::Punctuation],
                [':', Scope::Punctuation],
                [$type, Scope::BuiltInType],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function builtinTypeProvider(): iterable
    {
        foreach (['string', 'int', 'float', 'bool', 'array', 'callable', 'iterable', 'object', 'mixed', 'null', 'false', 'true', 'self', 'parent', 'INT', 'Self'] as $type) {
            yield $type => [$type];
        }
    }

    #[DataProvider('returnOnlyTypeProvider')]
    public function testBuiltinReturnOnlyTypes(string $type): void
    {
        $this->assertSemanticTokens(
            "function f(): {$type} {}",
            [
                ['function', Scope::KeywordDeclaration],
                ['f', Scope::FunctionDefinition],
                ['(', Scope::Punctuation],
                [')', Scope::Punctuation],
                [':', Scope::Punctuation],
                [$type, Scope::BuiltInType],
                ['{', Scope::Punctuation],
                ['}', Scope::Punctuation],
            ],
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function returnOnlyTypeProvider(): iterable
    {
        foreach (['void', 'never', 'static'] as $type) {
            yield $type => [$type];
        }
    }

    /**
     * Asserts the scopes of the listed tokens, in order, ignoring the tokens in between.
     *
     * @param list<array{string, Scope}> $expected
     */
    private function assertScopesInOrder(string $code, array $expected): void
    {
        $actual = [];
        $position = 0;

        foreach ($this->parseCode($code)->getTokens() as $token) {
            if (isset($expected[$position]) && $expected[$position][0] === $token->getText()) {
                $actual[] = [$token->getText(), $token->getScope()];
                ++$position;
            }
        }

        self::assertSame($expected, $actual);
    }
}
