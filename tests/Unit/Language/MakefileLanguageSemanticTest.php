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

use Alto\Code\Highlight\Highlighter;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Language\MakefileLanguage;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use Alto\Code\Highlight\Theme\AltoTheme;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(MakefileLanguage::class)]
final class MakefileLanguageSemanticTest extends SemanticLanguageTestCase
{
    protected function createLanguage(): LanguageInterface
    {
        return new MakefileLanguage();
    }

    public function testIdentifierIsMakefile(): void
    {
        self::assertSame('makefile', (new MakefileLanguage())->getIdentifier());
    }

    public function testHighlighterRendersAssignmentAndRecipe(): void
    {
        $html = (new Highlighter(new AltoTheme()))->highlight("APP := alto\ntest:\n\t@vendor/bin/phpunit", 'makefile');

        self::assertStringContainsString('<span class="alto-variable">APP</span>', $html);
        self::assertStringContainsString('<span class="alto-operator">:=</span>', $html);
        self::assertStringContainsString('<span class="alto-function">test</span>', $html);
        self::assertStringContainsString('<span class="alto-function">vendor/bin/phpunit</span>', $html);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function sourceProvider(): iterable
    {
        yield 'example' => ["APP := alto\nSOURCES := \$(wildcard src/*.php)\n.PHONY: test build\ntest:\n\t@vendor/bin/phpunit\nbuild: \$(SOURCES)\n\t@echo \"Building \$(APP)\"\n\t@php tools/build.php\n"];
        yield 'fixture' => [(string) file_get_contents(dirname(__DIR__, 2) . '/Language/makefile/comprehensive.mk')];
        yield 'crlf' => ["A = 1 \\\r\n  2\r\nall: a \\\r\n\tb\r\n\techo \"x \\\r\n\ty\" \\\r\n\t&& true\r\n"];
        yield 'unterminated' => ["X = \$(foo\nY = \${bar\n\techo \"open\nZ = 'a\n\t\$(shell\n\$"];
        yield 'dollar before separator' => ["a \$\$?= b\n>>\$&: 1\nx \$\n= y\n\"\t,\$\n&X=+o"];
        yield 'empty' => [''];
        yield 'blank lines' => ["\n\n \t\n"];
    }

    #[DataProvider('sourceProvider')]
    public function testOutputRebuildsInputAndWhitespaceScopeIsBlank(string $code): void
    {
        $tokens = $this->parseCode($code)->getTokens();

        self::assertSame($code, implode('', array_map(static fn(ParsedToken $token): string => $token->text, $tokens)));

        foreach ($tokens as $token) {
            self::assertNotSame('', $token->text);
            if (Scope::Whitespace === $token->scope) {
                self::assertSame('', trim($token->text), sprintf('Non-blank text "%s" uses Scope::Whitespace', $token->text));
            }
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function assignmentOperatorProvider(): iterable
    {
        foreach (['=', ':=', '::=', ':::=', '?=', '+=', '!='] as $operator) {
            yield $operator => [$operator];
        }
    }

    #[DataProvider('assignmentOperatorProvider')]
    public function testEveryAssignmentOperator(string $operator): void
    {
        $expected = [
            ['APP', Scope::Variable],
            [$operator, Scope::Operator],
            ['alto', Scope::MarkupText],
            ['test', Scope::MarkupText],
        ];

        $this->assertSemanticTokens("APP {$operator} alto test", $expected);
        $this->assertSemanticTokens("APP{$operator}alto test", $expected);
    }

    public function testAssignmentValues(): void
    {
        $this->assertSemanticTokens(
            "DESTDIR ?=\nJOBS = 4\nMSG = \"a \$(X) b\" 'c' # note\nHASH = a\\#b",
            [
                ['DESTDIR', Scope::Variable],
                ['?=', Scope::Operator],
                ['JOBS', Scope::Variable],
                ['=', Scope::Operator],
                ['4', Scope::Number],
                ['MSG', Scope::Variable],
                ['=', Scope::Operator],
                ['"a ', Scope::String],
                ['$(X)', Scope::Variable],
                [' b"', Scope::String],
                ["'c'", Scope::String],
                ['# note', Scope::Comment],
                ['HASH', Scope::Variable],
                ['=', Scope::Operator],
                ['a\#b', Scope::MarkupText],
            ],
        );
    }

    public function testHashInsideQuotedValueStartsComment(): void
    {
        $this->assertSemanticTokens(
            'X = "a#b" c',
            [
                ['X', Scope::Variable],
                ['=', Scope::Operator],
                ['"a', Scope::String],
                ['#b" c', Scope::Comment],
            ],
        );
    }

    public function testComputedVariableName(): void
    {
        $this->assertSemanticTokens(
            '$(PREFIX)_FLAGS := -O2',
            [
                ['$(PREFIX)', Scope::Variable],
                ['_FLAGS', Scope::Variable],
                [':=', Scope::Operator],
                ['-O2', Scope::MarkupText],
            ],
        );
    }

    public function testModifiersBeforeAssignments(): void
    {
        $this->assertSemanticTokens(
            "override CFLAGS += -g\nexport PATH := /bin\nprivate X = 1\noverride export Y ?= 2\nexport CC CFLAGS\nunexport INTERNAL\nexport\nexport = 1",
            [
                ['override', Scope::Keyword],
                ['CFLAGS', Scope::Variable],
                ['+=', Scope::Operator],
                ['-g', Scope::MarkupText],
                ['export', Scope::Keyword],
                ['PATH', Scope::Variable],
                [':=', Scope::Operator],
                ['/bin', Scope::MarkupText],
                ['private', Scope::Keyword],
                ['X', Scope::Variable],
                ['=', Scope::Operator],
                ['1', Scope::Number],
                ['override', Scope::Keyword],
                ['export', Scope::Keyword],
                ['Y', Scope::Variable],
                ['?=', Scope::Operator],
                ['2', Scope::Number],
                ['export', Scope::Keyword],
                ['CC', Scope::Variable],
                ['CFLAGS', Scope::Variable],
                ['unexport', Scope::Keyword],
                ['INTERNAL', Scope::Variable],
                ['export', Scope::Keyword],
                ['export', Scope::Variable],
                ['=', Scope::Operator],
                ['1', Scope::Number],
            ],
        );
    }

    public function testDirectiveWordsUsedAsNames(): void
    {
        $this->assertSemanticTokens(
            "include_dirs = a\nvpath: b\ninclude:c\nVPATH = src:lib",
            [
                ['include_dirs', Scope::Variable],
                ['=', Scope::Operator],
                ['a', Scope::MarkupText],
                ['vpath', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
                ['b', Scope::MarkupText],
                ['include', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
                ['c', Scope::MarkupText],
                ['VPATH', Scope::Variable],
                ['=', Scope::Operator],
                ['src:lib', Scope::MarkupText],
            ],
        );
    }

    public function testDefineBlockKeepsBodyAsRawText(): void
    {
        $this->assertSemanticTokens(
            "define HELP :=\nUsage: make # not a comment\n\t\$(CC) \$\$@\nendef # end",
            [
                ['define', Scope::Keyword],
                ['HELP', Scope::Variable],
                [':=', Scope::Operator],
                ['Usage:', Scope::MarkupText],
                ['make', Scope::MarkupText],
                ['#', Scope::MarkupText],
                ['not', Scope::MarkupText],
                ['a', Scope::MarkupText],
                ['comment', Scope::MarkupText],
                ['$(CC)', Scope::Variable],
                ['$$@', Scope::Variable],
                ['endef', Scope::Keyword],
                ['# end', Scope::Comment],
            ],
        );
    }

    public function testNestedDefineAndUndefine(): void
    {
        $this->assertSemanticTokens(
            "override define OUTER\ndefine INNER\nendef\nx \\\nendef\nundefine OUTER\nall:",
            [
                ['override', Scope::Keyword],
                ['define', Scope::Keyword],
                ['OUTER', Scope::Variable],
                ['define', Scope::MarkupText],
                ['INNER', Scope::MarkupText],
                ['endef', Scope::MarkupText],
                ['x', Scope::MarkupText],
                ['\\', Scope::MarkupText],
                ['endef', Scope::Keyword],
                ['undefine', Scope::Keyword],
                ['OUTER', Scope::Variable],
                ['all', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
            ],
        );
    }

    public function testRuleTargetsAndPrerequisites(): void
    {
        $this->assertSemanticTokens(
            "all: build test\n.PHONY : all\nall:: more\nlib.so lib.h &: gen.c\n\$(OBJS): %.o: %.c | build\n.c.o:",
            [
                ['all', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
                ['build', Scope::MarkupText],
                ['test', Scope::MarkupText],
                ['.PHONY', Scope::Meta],
                [':', Scope::Punctuation],
                ['all', Scope::MarkupText],
                ['all', Scope::FunctionDefinition],
                ['::', Scope::Punctuation],
                ['more', Scope::MarkupText],
                ['lib.so', Scope::FunctionDefinition],
                ['lib.h', Scope::FunctionDefinition],
                ['&:', Scope::Punctuation],
                ['gen.c', Scope::MarkupText],
                ['$(OBJS)', Scope::Variable],
                [':', Scope::Punctuation],
                ['%.o', Scope::MarkupText],
                [':', Scope::Punctuation],
                ['%.c', Scope::MarkupText],
                ['|', Scope::Operator],
                ['build', Scope::MarkupText],
                ['.c.o', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
            ],
        );
    }

    public function testParenthesesInsideTargetReferenceAndRedirectAfterCommand(): void
    {
        $this->assertSemanticTokens(
            "\$(word 1,(a)): b\n\tcat>out",
            [
                ['$(', Scope::Punctuation],
                ['word', Scope::FunctionBuiltin],
                ['1', Scope::Number],
                [',', Scope::Punctuation],
                ['(', Scope::MarkupText],
                ['a', Scope::MarkupText],
                [')', Scope::MarkupText],
                [')', Scope::Punctuation],
                [':', Scope::Punctuation],
                ['b', Scope::MarkupText],
                ['cat', Scope::FunctionCall],
                ['>', Scope::Operator],
                ['out', Scope::MarkupText],
            ],
        );
    }

    public function testRuleWithInlineRecipeAndComment(): void
    {
        $this->assertSemanticTokens(
            "clean: ; @rm -f *.o # tidy\nbuild: src # sources",
            [
                ['clean', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
                [';', Scope::Punctuation],
                ['@', Scope::Operator],
                ['rm', Scope::FunctionCall],
                ['-f', Scope::MarkupText],
                ['*.o', Scope::MarkupText],
                ['# tidy', Scope::Comment],
                ['build', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
                ['src', Scope::MarkupText],
                ['# sources', Scope::Comment],
            ],
        );
    }

    public function testTargetSpecificVariables(): void
    {
        $this->assertSemanticTokens(
            "debug: CFLAGS += -g\nprod: override LEVEL := 3\nfoo: X = \$(A:.c=.o)\n\tnot-a-recipe",
            [
                ['debug', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
                ['CFLAGS', Scope::Variable],
                ['+=', Scope::Operator],
                ['-g', Scope::MarkupText],
                ['prod', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
                ['override', Scope::Keyword],
                ['LEVEL', Scope::Variable],
                [':=', Scope::Operator],
                ['3', Scope::Number],
                ['foo', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
                ['X', Scope::Variable],
                ['=', Scope::Operator],
                ['$(', Scope::Punctuation],
                ['A', Scope::Variable],
                [':', Scope::Punctuation],
                ['.c', Scope::MarkupText],
                ['=', Scope::Operator],
                ['.o', Scope::MarkupText],
                [')', Scope::Punctuation],
                ['not-a-recipe', Scope::FunctionCall],
            ],
        );
    }

    public function testRecipePrefixesCommandsAndArguments(): void
    {
        $this->assertSemanticTokens(
            "t:\n\t@echo test build\n\t-rm -f a/b\n\t+\$(MAKE) -C sub\n\t@- chmod 755 app\n\t./run --x=1",
            [
                ['t', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
                ['@', Scope::Operator],
                ['echo', Scope::FunctionCall],
                ['test', Scope::MarkupText],
                ['build', Scope::MarkupText],
                ['-', Scope::Operator],
                ['rm', Scope::FunctionCall],
                ['-f', Scope::MarkupText],
                ['a/b', Scope::MarkupText],
                ['+', Scope::Operator],
                ['$(MAKE)', Scope::Variable],
                ['-C', Scope::MarkupText],
                ['sub', Scope::MarkupText],
                ['@-', Scope::Operator],
                ['chmod', Scope::FunctionCall],
                ['755', Scope::Number],
                ['app', Scope::MarkupText],
                ['./run', Scope::FunctionCall],
                ['--x=1', Scope::MarkupText],
            ],
        );
    }

    public function testRecipeAutomaticAndShellVariables(): void
    {
        $this->assertSemanticTokens(
            "t:\n\tcc \$@ \$< \$^ \$+ \$? \$* \$% \$| \$(@D) \$(<F) \$\$HOME \$\${USER} \$\$1 \$\$\$\$ \$\$",
            [
                ['t', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
                ['cc', Scope::FunctionCall],
                ['$@', Scope::Variable],
                ['$<', Scope::Variable],
                ['$^', Scope::Variable],
                ['$+', Scope::Variable],
                ['$?', Scope::Variable],
                ['$*', Scope::Variable],
                ['$%', Scope::Variable],
                ['$|', Scope::Variable],
                ['$(@D)', Scope::Variable],
                ['$(<F)', Scope::Variable],
                ['$$HOME', Scope::Variable],
                ['$${USER}', Scope::Variable],
                ['$$1', Scope::Variable],
                ['$$$$', Scope::Variable],
                ['$$', Scope::Variable],
            ],
        );
    }

    public function testRecipeShellOperatorsAndSubstitutions(): void
    {
        $this->assertSemanticTokens(
            "t:\n\ttest -f x && echo y || exit 1; ls | wc -l > out 2>&1 &\n\techo \$\$(date) `pwd` < in\n\t(cd sub && make)",
            [
                ['t', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
                ['test', Scope::FunctionCall],
                ['-f', Scope::MarkupText],
                ['x', Scope::MarkupText],
                ['&&', Scope::Operator],
                ['echo', Scope::FunctionCall],
                ['y', Scope::MarkupText],
                ['||', Scope::Operator],
                ['exit', Scope::FunctionCall],
                ['1', Scope::Number],
                [';', Scope::Punctuation],
                ['ls', Scope::FunctionCall],
                ['|', Scope::Operator],
                ['wc', Scope::FunctionCall],
                ['-l', Scope::MarkupText],
                ['>', Scope::Operator],
                ['out', Scope::MarkupText],
                ['2', Scope::Number],
                ['>&', Scope::Operator],
                ['1', Scope::Number],
                ['&', Scope::Operator],
                ['echo', Scope::FunctionCall],
                ['$$(', Scope::Punctuation],
                ['date', Scope::FunctionCall],
                [')', Scope::Punctuation],
                ['`pwd`', Scope::String],
                ['<', Scope::Operator],
                ['in', Scope::MarkupText],
                ['(', Scope::Punctuation],
                ['cd', Scope::FunctionCall],
                ['sub', Scope::MarkupText],
                ['&&', Scope::Operator],
                ['make', Scope::FunctionCall],
                [')', Scope::Punctuation],
            ],
        );
    }

    public function testRecipeShellKeywords(): void
    {
        $this->assertSemanticTokens(
            "t:\n\tfor f in \$(FILES); do \\\n\t\techo \$\$f; \\\n\tdone\n\tif [ -d x ]; then { echo in; }; fi\n\tcase \$\$x in\n\tesac\n\t! true",
            [
                ['t', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
                ['for', Scope::Keyword],
                ['f', Scope::Variable],
                ['in', Scope::Keyword],
                ['$(FILES)', Scope::Variable],
                [';', Scope::Punctuation],
                ['do', Scope::Keyword],
                ['\\', Scope::Punctuation],
                ['echo', Scope::FunctionCall],
                ['$$f', Scope::Variable],
                [';', Scope::Punctuation],
                ['\\', Scope::Punctuation],
                ['done', Scope::Keyword],
                ['if', Scope::Keyword],
                ['[', Scope::FunctionCall],
                ['-d', Scope::MarkupText],
                ['x', Scope::MarkupText],
                [']', Scope::MarkupText],
                [';', Scope::Punctuation],
                ['then', Scope::Keyword],
                ['{', Scope::Keyword],
                ['echo', Scope::FunctionCall],
                ['in', Scope::MarkupText],
                [';', Scope::Punctuation],
                ['}', Scope::Keyword],
                [';', Scope::Punctuation],
                ['fi', Scope::Keyword],
                ['case', Scope::Keyword],
                ['$$x', Scope::Variable],
                ['in', Scope::Keyword],
                ['esac', Scope::Keyword],
                ['!', Scope::Keyword],
                ['true', Scope::FunctionCall],
            ],
        );
    }

    public function testRecipeStringsCommentsAndEscapes(): void
    {
        $this->assertSemanticTokens(
            "t:\n\techo \"say \\\"\$@\\\"\" 'a\\' b 'c \$(X)' # done\n\tfind . -exec rm {} \\; a#b\n\tFOO=bar CFLAGS=\"-O2\" cc \$(X)\n\t# shell comment\n\t\"\$(CC)\" -v",
            [
                ['t', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
                ['echo', Scope::FunctionCall],
                ['"say \"', Scope::String],
                ['$@', Scope::Variable],
                ['\""', Scope::String],
                ["'a\\'", Scope::String],
                ['b', Scope::MarkupText],
                ["'c ", Scope::String],
                ['$(X)', Scope::Variable],
                ["'", Scope::String],
                ['# done', Scope::Comment],
                ['find', Scope::FunctionCall],
                ['.', Scope::MarkupText],
                ['-exec', Scope::MarkupText],
                ['rm', Scope::MarkupText],
                ['{}', Scope::MarkupText],
                ['\;', Scope::MarkupText],
                ['a#b', Scope::MarkupText],
                ['FOO', Scope::Variable],
                ['=', Scope::Operator],
                ['bar', Scope::MarkupText],
                ['CFLAGS', Scope::Variable],
                ['=', Scope::Operator],
                ['"-O2"', Scope::String],
                ['cc', Scope::FunctionCall],
                ['$(X)', Scope::Variable],
                ['# shell comment', Scope::Comment],
                ['"', Scope::String],
                ['$(CC)', Scope::Variable],
                ['"', Scope::String],
                ['-v', Scope::MarkupText],
            ],
        );
    }

    public function testRecipeContinuationKeepsStringOpen(): void
    {
        $this->assertSemanticTokens(
            "t:\n\techo \"a \\\n\tb\" c\n\t\$(CC)\$(FLAGS)/x y",
            [
                ['t', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
                ['echo', Scope::FunctionCall],
                ["\"a \\\n\tb\"", Scope::String],
                ['c', Scope::MarkupText],
                ['$(CC)', Scope::Variable],
                ['$(FLAGS)', Scope::Variable],
                ['/x', Scope::FunctionCall],
                ['y', Scope::MarkupText],
            ],
        );
    }

    public function testFunctionCalls(): void
    {
        $this->assertSemanticTokens(
            'X = $(patsubst %.c,%.o,$(wildcard src/*.c)) $(call fn,a,b) $(foreach d,$(DIRS),$(d)/) $(origin CC) $(word 2,(a b))',
            [
                ['X', Scope::Variable],
                ['=', Scope::Operator],
                ['$(', Scope::Punctuation],
                ['patsubst', Scope::FunctionBuiltin],
                ['%.c', Scope::MarkupText],
                [',', Scope::Punctuation],
                ['%.o', Scope::MarkupText],
                [',', Scope::Punctuation],
                ['$(', Scope::Punctuation],
                ['wildcard', Scope::FunctionBuiltin],
                ['src/*.c', Scope::MarkupText],
                [')', Scope::Punctuation],
                [')', Scope::Punctuation],
                ['$(', Scope::Punctuation],
                ['call', Scope::FunctionBuiltin],
                ['fn', Scope::FunctionCall],
                [',', Scope::Punctuation],
                ['a', Scope::MarkupText],
                [',', Scope::Punctuation],
                ['b', Scope::MarkupText],
                [')', Scope::Punctuation],
                ['$(', Scope::Punctuation],
                ['foreach', Scope::FunctionBuiltin],
                ['d', Scope::Variable],
                [',', Scope::Punctuation],
                ['$(DIRS)', Scope::Variable],
                [',', Scope::Punctuation],
                ['$(d)', Scope::Variable],
                ['/', Scope::MarkupText],
                [')', Scope::Punctuation],
                ['$(', Scope::Punctuation],
                ['origin', Scope::FunctionBuiltin],
                ['CC', Scope::Variable],
                [')', Scope::Punctuation],
                ['$(', Scope::Punctuation],
                ['word', Scope::FunctionBuiltin],
                ['2', Scope::Number],
                [',', Scope::Punctuation],
                ['(', Scope::MarkupText],
                ['a', Scope::MarkupText],
                ['b', Scope::MarkupText],
                [')', Scope::MarkupText],
                [')', Scope::Punctuation],
            ],
        );
    }

    public function testFunctionArgumentsSpanContinuationsAndKeepHash(): void
    {
        $this->assertSemanticTokens(
            "\$(info a#b \\\n  \${shell \\\n\tdate})",
            [
                ['$(', Scope::Punctuation],
                ['info', Scope::FunctionBuiltin],
                ['a#b', Scope::MarkupText],
                ['\\', Scope::Punctuation],
                ['${', Scope::Punctuation],
                ['shell', Scope::FunctionBuiltin],
                ['\\', Scope::Punctuation],
                ['date', Scope::MarkupText],
                ['}', Scope::Punctuation],
                [')', Scope::Punctuation],
            ],
        );
    }

    public function testReferenceForms(): void
    {
        $this->assertSemanticTokens(
            'X = ${CC} $() $($(ARCH)_FLAGS) ${SRC:%.c=%.o} $(not a function) $a $ end $(sub (x) \\' . "\n" . 'y) $(unclosed',
            [
                ['X', Scope::Variable],
                ['=', Scope::Operator],
                ['${CC}', Scope::Variable],
                ['$()', Scope::Variable],
                ['$(', Scope::Punctuation],
                ['$(ARCH)', Scope::Variable],
                ['_FLAGS', Scope::Variable],
                [')', Scope::Punctuation],
                ['${', Scope::Punctuation],
                ['SRC', Scope::Variable],
                [':', Scope::Punctuation],
                ['%.c', Scope::MarkupText],
                ['=', Scope::Operator],
                ['%.o', Scope::MarkupText],
                ['}', Scope::Punctuation],
                ['$(', Scope::Punctuation],
                ['not', Scope::Variable],
                ['a', Scope::Variable],
                ['function', Scope::Variable],
                [')', Scope::Punctuation],
                ['$a', Scope::Variable],
                ['$', Scope::MarkupText],
                ['end', Scope::MarkupText],
                ['$(', Scope::Punctuation],
                ['sub', Scope::Variable],
                ['(', Scope::Variable],
                ['x', Scope::Variable],
                [')', Scope::Variable],
                ['\\', Scope::Punctuation],
                ['y', Scope::Variable],
                [')', Scope::Punctuation],
                ['$(', Scope::Punctuation],
                ['unclosed', Scope::Variable],
            ],
        );
    }

    public function testConditionals(): void
    {
        $this->assertSemanticTokens(
            "ifeq (\$(OS),Windows_NT) # win\nEXE = .exe\nelse ifneq \"\$(CC)\" 'gcc'\nelse ifdef DEBUG\nelse\nendif # done\nifndef \$(V)\nifeq (\$(word 1,a),(b)) # c\nifeq(a,b)\nendif",
            [
                ['ifeq', Scope::Keyword],
                ['(', Scope::Punctuation],
                ['$(OS)', Scope::Variable],
                [',', Scope::Punctuation],
                ['Windows_NT', Scope::MarkupText],
                [')', Scope::Punctuation],
                ['# win', Scope::Comment],
                ['EXE', Scope::Variable],
                ['=', Scope::Operator],
                ['.exe', Scope::MarkupText],
                ['else', Scope::Keyword],
                ['ifneq', Scope::Keyword],
                ['"', Scope::String],
                ['$(CC)', Scope::Variable],
                ['"', Scope::String],
                ["'gcc'", Scope::String],
                ['else', Scope::Keyword],
                ['ifdef', Scope::Keyword],
                ['DEBUG', Scope::Variable],
                ['else', Scope::Keyword],
                ['endif', Scope::Keyword],
                ['# done', Scope::Comment],
                ['ifndef', Scope::Keyword],
                ['$(V)', Scope::Variable],
                ['ifeq', Scope::Keyword],
                ['(', Scope::Punctuation],
                ['$(', Scope::Punctuation],
                ['word', Scope::FunctionBuiltin],
                ['1', Scope::Number],
                [',', Scope::Punctuation],
                ['a', Scope::MarkupText],
                [')', Scope::Punctuation],
                [',', Scope::Punctuation],
                ['(', Scope::MarkupText],
                ['b', Scope::MarkupText],
                [')', Scope::MarkupText],
                [')', Scope::Punctuation],
                ['# c', Scope::Comment],
                ['ifeq', Scope::Keyword],
                ['(', Scope::Punctuation],
                ['a', Scope::MarkupText],
                [',', Scope::Punctuation],
                ['b', Scope::MarkupText],
                [')', Scope::Punctuation],
                ['endif', Scope::Keyword],
            ],
        );
    }

    public function testCommentInsideConditionArguments(): void
    {
        $this->assertSemanticTokens(
            'ifeq (a, # b',
            [
                ['ifeq', Scope::Keyword],
                ['(', Scope::Punctuation],
                ['a', Scope::MarkupText],
                [',', Scope::Punctuation],
                ['# b', Scope::Comment],
            ],
        );
    }

    public function testIncludeAndVpathDirectives(): void
    {
        $this->assertSemanticTokens(
            "include config.mk \$(DEPS)\n-include local.mk\nsinclude opt.mk\nvpath %.c src",
            [
                ['include', Scope::Keyword],
                ['config.mk', Scope::MarkupText],
                ['$(DEPS)', Scope::Variable],
                ['-include', Scope::Keyword],
                ['local.mk', Scope::MarkupText],
                ['sinclude', Scope::Keyword],
                ['opt.mk', Scope::MarkupText],
                ['vpath', Scope::Keyword],
                ['%.c', Scope::MarkupText],
                ['src', Scope::MarkupText],
            ],
        );
    }

    public function testCommentsAndLineContinuations(): void
    {
        $this->assertSemanticTokens(
            "# first \\\n  still comment\nSRC = a.c \\\n\tb.c\nall: a \\\n  b\n  # indented\n\$(eval X)",
            [
                ["# first \\\n  still comment", Scope::Comment],
                ['SRC', Scope::Variable],
                ['=', Scope::Operator],
                ['a.c', Scope::MarkupText],
                ['\\', Scope::Punctuation],
                ['b.c', Scope::MarkupText],
                ['all', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
                ['a', Scope::MarkupText],
                ['\\', Scope::Punctuation],
                ['b', Scope::MarkupText],
                ['# indented', Scope::Comment],
                ['$(', Scope::Punctuation],
                ['eval', Scope::FunctionBuiltin],
                ['X', Scope::MarkupText],
                [')', Scope::Punctuation],
            ],
        );
    }

    public function testCommentKeepsLoneCarriageReturnAndStopsAtCrlf(): void
    {
        $this->assertSemanticTokens(
            "# a\rb \\\r\nc\r\nX = a\rb",
            [
                ["# a\rb \\\r\nc", Scope::Comment],
                ['X', Scope::Variable],
                ['=', Scope::Operator],
                ["a\rb", Scope::MarkupText],
            ],
        );
    }

    public function testTabLinesOutsideRulesAreStatementsOnlyWhenTheyLookLikeOne(): void
    {
        $this->assertSemanticTokens(
            "\tgcc -o main main.c\n\tX = 1\nall:\n# comment\nifdef V\n\t@echo \$(X)\nendif\nY = 2\n\tZ := 3\n\techo \"a=b\"\n\tifdef Q",
            [
                ['gcc', Scope::FunctionCall],
                ['-o', Scope::MarkupText],
                ['main', Scope::MarkupText],
                ['main.c', Scope::MarkupText],
                ['X', Scope::Variable],
                ['=', Scope::Operator],
                ['1', Scope::Number],
                ['all', Scope::FunctionDefinition],
                [':', Scope::Punctuation],
                ['# comment', Scope::Comment],
                ['ifdef', Scope::Keyword],
                ['V', Scope::Variable],
                ['@', Scope::Operator],
                ['echo', Scope::FunctionCall],
                ['$(X)', Scope::Variable],
                ['endif', Scope::Keyword],
                ['Y', Scope::Variable],
                ['=', Scope::Operator],
                ['2', Scope::Number],
                ['Z', Scope::Variable],
                [':=', Scope::Operator],
                ['3', Scope::Number],
                ['echo', Scope::FunctionCall],
                ['"a=b"', Scope::String],
                ['ifdef', Scope::Keyword],
                ['Q', Scope::Variable],
            ],
        );
    }

    public function testParserStateResetsBetweenCalls(): void
    {
        $language = new MakefileLanguage();
        $language->parse("define X\nall:\n\tcmd");

        $tokens = array_values(array_filter(
            $language->parse("\tcmd")->getTokens(),
            static fn(ParsedToken $token): bool => Scope::Whitespace !== $token->scope,
        ));

        self::assertCount(1, $tokens);
        self::assertSame('cmd', $tokens[0]->text);
        self::assertSame(Scope::FunctionCall, $tokens[0]->scope);
    }
}
