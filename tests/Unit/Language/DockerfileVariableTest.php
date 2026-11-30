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

use Alto\Code\Highlight\Language\DockerfileLanguage;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;

#[CoversClass(DockerfileLanguage::class)]
final class DockerfileVariableTest extends SemanticLanguageTestCase
{
    private const PARSE_TIME_LIMIT = 10.0;

    protected function createLanguage(): LanguageInterface
    {
        return new DockerfileLanguage();
    }

    /**
     * @return iterable<string, array{string, list<array{string, Scope}>}>
     */
    public static function variableProvider(): iterable
    {
        yield 'plain variable' => [
            'ENV PATH=/usr/bin:$PATH',
            [
                ['ENV', Scope::KeywordDeclaration],
                ['PATH=/usr/bin:', Scope::MarkupText],
                ['$PATH', Scope::Variable],
            ],
        ];
        yield 'positional parameter' => [
            'RUN echo $1',
            [
                ['RUN', Scope::KeywordDeclaration],
                ['echo', Scope::MarkupText],
                ['$1', Scope::Variable],
            ],
        ];
        yield 'braced variable' => [
            'RUN echo ${VAR}/bin',
            [
                ['RUN', Scope::KeywordDeclaration],
                ['echo', Scope::MarkupText],
                ['${VAR}', Scope::Variable],
                ['/bin', Scope::MarkupText],
            ],
        ];
        yield 'braced variable with default' => [
            'ARG IMAGE=${BASE:-alpine}',
            [
                ['ARG', Scope::KeywordDeclaration],
                ['IMAGE=', Scope::MarkupText],
                ['${BASE:-alpine}', Scope::Variable],
            ],
        ];
        yield 'nested default' => [
            'ENV DIR=${A:-${B}}/x',
            [
                ['ENV', Scope::KeywordDeclaration],
                ['DIR=', Scope::MarkupText],
                ['${A:-${B}}', Scope::Variable],
                ['/x', Scope::MarkupText],
            ],
        ];
        yield 'shell process id' => [
            'RUN echo $$',
            [
                ['RUN', Scope::KeywordDeclaration],
                ['echo', Scope::MarkupText],
                ['$$', Scope::Variable],
            ],
        ];
        yield 'escaped dollar' => [
            'RUN echo \$HOME',
            [
                ['RUN', Scope::KeywordDeclaration],
                ['echo', Scope::MarkupText],
                ['\$HOME', Scope::MarkupText],
            ],
        ];
        yield 'escaped dollar inside a word' => [
            'RUN echo price\$5',
            [
                ['RUN', Scope::KeywordDeclaration],
                ['echo', Scope::MarkupText],
                ['price\$5', Scope::MarkupText],
            ],
        ];
        yield 'lone dollar' => [
            'RUN echo $ ok',
            [
                ['RUN', Scope::KeywordDeclaration],
                ['echo', Scope::MarkupText],
                ['$', Scope::MarkupText],
                ['ok', Scope::MarkupText],
            ],
        ];
        yield 'dollar at end of line' => [
            'RUN echo $',
            [
                ['RUN', Scope::KeywordDeclaration],
                ['echo', Scope::MarkupText],
                ['$', Scope::MarkupText],
            ],
        ];
        yield 'unclosed brace' => [
            'RUN echo ${X',
            [
                ['RUN', Scope::KeywordDeclaration],
                ['echo', Scope::MarkupText],
                ['${X', Scope::MarkupText],
            ],
        ];
        yield 'unclosed brace before more arguments' => [
            'RUN echo ${X y',
            [
                ['RUN', Scope::KeywordDeclaration],
                ['echo', Scope::MarkupText],
                ['${X', Scope::MarkupText],
                ['y', Scope::MarkupText],
            ],
        ];
        yield 'variable inside double quotes stays in the string' => [
            'RUN echo "$HOME"',
            [
                ['RUN', Scope::KeywordDeclaration],
                ['echo', Scope::MarkupText],
                ['"$HOME"', Scope::String],
            ],
        ];
    }

    /**
     * @param list<array{string, Scope}> $expected
     */
    #[DataProvider('variableProvider')]
    public function testVariableScopes(string $code, array $expected): void
    {
        $this->assertSemanticTokens($code, $expected);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function roundTripProvider(): iterable
    {
        foreach (self::variableProvider() as $name => [$code]) {
            yield $name => [$code];
        }

        yield 'several stalls on one line' => ['RUN a ${ b ${{ c $ d \\'];
        yield 'dollar before a quote' => ['RUN echo $"x" $\'y\''];
        yield 'multiline with continuation' => ["RUN echo \${X \\\n    \$ \${Y:-z}"];
    }

    #[DataProvider('roundTripProvider')]
    public function testTokenTextsRebuildSource(string $code): void
    {
        $text = implode('', array_map(
            static fn(ParsedToken $token): string => $token->getText(),
            $this->parseCode($code)->getTokens(),
        ));

        self::assertSame($code, $text);
    }

    public function testUnclosedBraceParsesInBoundedTime(): void
    {
        $code = str_repeat("RUN echo \${X \$ \${\n", 200);

        // A child process can be killed if the parser stalls; an in-process loop could not be.
        $script = \sprintf(
            'require %s; echo count((new %s())->parse(%s));',
            var_export(\dirname(__DIR__, 3) . '/vendor/autoload.php', true),
            '\\' . DockerfileLanguage::class,
            var_export($code, true),
        );
        $process = proc_open([\PHP_BINARY, '-r', $script], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        self::assertIsResource($process);

        $deadline = microtime(true) + self::PARSE_TIME_LIMIT;
        while (proc_get_status($process)['running'] && microtime(true) < $deadline) {
            usleep(10_000);
        }

        $stalled = proc_get_status($process)['running'];
        if ($stalled) {
            proc_terminate($process, 9);
        }
        $output = stream_get_contents($pipes[1]);
        $errors = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        self::assertFalse($stalled, \sprintf('parse() did not return within %.0f seconds', self::PARSE_TIME_LIMIT));
        self::assertSame('', $errors);
        self::assertSame((string) \count($this->parseCode($code)), $output);
    }
}
