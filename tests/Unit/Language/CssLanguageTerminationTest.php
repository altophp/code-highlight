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

use Alto\Code\Highlight\Language\AbstractCssLanguage;
use Alto\Code\Highlight\Language\CssLanguage;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Verifies that the CSS parser always returns and rebuilds its input exactly.
 *
 * Every input runs in a child PHP process with a time limit, so a parser that stops
 * advancing fails the test instead of freezing the suite.
 */
#[CoversClass(CssLanguage::class)]
#[CoversClass(AbstractCssLanguage::class)]
final class CssLanguageTerminationTest extends TestCase
{
    private const int TIME_LIMIT_SECONDS = 20;

    private const int FUZZ_SEED = 20261129;

    private const int FUZZ_CASES = 300;

    public function testValidCssThatUsedToHangTerminates(): void
    {
        $results = $this->parseInChildProcess([
            ['css', 'a { background: url(http://x.com/a.png); }'],
            ['css', 'a { *zoom: 1; }'],
            ['css', 'a { width: calc((1px + 2px)); }'],
            ['css', 'a { _height: 1px; }'],
        ]);

        foreach ($results as $result) {
            self::assertTrue($result['roundTrip'], 'Output does not rebuild the input: ' . $result['code']);
        }
    }

    public function testSubclassWithNonAdvancingHelpersTerminates(): void
    {
        $results = $this->parseInChildProcess([
            ['css-stalling', 'a { b: "x" c("y") } "z" d { e: f; }'],
        ]);

        self::assertTrue($results[0]['roundTrip'], 'Output does not rebuild the input: ' . $results[0]['code']);
    }

    public function testNestingPreludesAndAttributeSelectorsTerminate(): void
    {
        $modern = (string) file_get_contents(dirname(__DIR__, 2) . '/Language/css/modern.css');
        $results = $this->parseInChildProcess([
            ['css-stalling', '[a="x"] { b: c } .d { .e[f=\'g\'] { h: i } } @import "j" screen; @scope (.k["l"]) to (.m) { n: o }'],
            ['css-stalling', 'a { b: if(style(--c: "d"): 1; else: 2); "e" f { g: h } }'],
            ['css', $modern],
            ['scss', $modern],
            ['css', '@media (a: "b" { .c { d: e } } @scope (.f'],
            ['css', '.a { .b { .c { --d: { e }; } } } } } [g'],
        ]);

        foreach ($results as $result) {
            self::assertTrue($result['roundTrip'], 'Output does not rebuild the input: ' . $result['code']);
        }
    }

    public function testEmbeddedCssTerminates(): void
    {
        $results = $this->parseInChildProcess([
            ['html', "<style>\na { background: url(http://x.com/a.png); }\n</style>\n<p>Text</p>"],
            ['svg', '<svg xmlns="http://www.w3.org/2000/svg"><style>.a { fill: url(#g); *zoom: 1; }</style><rect class="a"/></svg>'],
            ['markdown', "# Title\n\n```css\na { width: calc((1px + 2px)); }\n```\n"],
            ['twig', '{% block body %}<style>a { background: url(http://x.com/a.png); }</style>{{ title }}{% endblock %}'],
        ]);

        $expectedTokens = [
            ['http://x.com/a.png', 'string'],
            ['*zoom', 'attribute.name'],
            ['calc', 'function.call'], ['(', 'punctuation'],
            ['http://x.com/a.png', 'string'],
        ];

        foreach ($results as $index => $result) {
            self::assertTrue($result['roundTrip'], 'Output does not rebuild the input: ' . $result['code']);
            self::assertContains($expectedTokens[$index], $result['tokens'], 'CSS was not parsed in: ' . $result['code']);
        }
    }

    public function testGeneratedCssTerminatesAndRoundTrips(): void
    {
        $snippets = self::generateSnippets();
        $cases = [
            ...array_map(static fn(string $code): array => ['css', $code], $snippets),
            ...array_map(static fn(string $code): array => ['scss', $code], $snippets),
        ];

        $results = $this->parseInChildProcess($cases);

        self::assertCount(2 * self::FUZZ_CASES, $results);
        foreach ($results as $result) {
            self::assertTrue($result['roundTrip'], 'Output does not rebuild the input: ' . $result['code']);
        }
    }

    /**
     * Large inputs that make a parser with a non-linear step run for minutes: unclosed
     * parentheses, a data URI, and statements that a lookahead could read again and again.
     */
    public function testLargePathologicalInputsTerminate(): void
    {
        $inputs = [
            'a { width: ' . str_repeat('calc(', 60_000) . '1px',
            'a { background: url(data:image/png;base64,' . str_repeat('QUFB', 500_000) . '); }',
            'a { background: url("data:image/png;base64,' . str_repeat('QUFB', 500_000) . '"); }',
            '.a { ' . str_repeat('x: url(/*);', 20_000),
            '.a { ' . str_repeat('[b=(];', 20_000),
            '.a { ' . str_repeat("x: y\n", 20_000) . '.b { }',
            '.a { ' . str_repeat('$b: c.d(#{e} // f' . "\n", 10_000),
        ];

        $results = $this->parseInChildProcess([
            ...array_map(static fn(string $code): array => ['css', $code], $inputs),
            ...array_map(static fn(string $code): array => ['scss', $code], $inputs),
        ], tokens: false);

        foreach ($results as $result) {
            self::assertTrue($result['roundTrip'], 'Output does not rebuild the input: ' . substr($result['code'], 0, 80));
        }
    }

    /**
     * Random combinations of selectors, declarations and at-rules, from a fixed seed.
     * A third of the snippets are truncated and some receive a stray character, so
     * unterminated strings, parentheses and blocks are covered too.
     *
     * @return list<string>
     */
    private static function generateSnippets(): array
    {
        $selectors = [
            'a', '.box', '#main', 'ul li', '*', 'div > p + span ~ em', '&:hover',
            'a[href^="http://"]', '[target=_blank i]', '[data-x]', '[*|href]',
            'li:nth-child(2n+1)', 'li:nth-child(2n of .item)', 'p::before', 'p:lang(en)',
            ':is(h1, .title)', ':where(.a, :not(.b))', 'a:has(> img, :is(.icon))',
        ];
        $declarations = [
            'color: red', 'background: url(http://x.com/a.png) no-repeat', "background: url('a b.png')",
            'src: url("f.woff2") format("woff2")', 'background: url(data:image/png;base64,AAA=)',
            '*zoom: 1', '_height: 1px', 'width: calc((1px + 2px))', 'height: min(10vh, max(2rem, 5px))',
            'padding: clamp(1rem, calc(2vw + 4px), 3rem)', 'margin: var(--gap, calc((1px + 2px)))',
            'color: red !important', 'margin: 0 ! important', '--gap: 8px', '--empty: ;', 'content: "a;b}"',
            "filter: progid:DXImageTransform.Microsoft.gradient(startColorstr='#000')",
            'font: 12px/1.5 "Inter", sans-serif', 'grid-template-columns: [full-start] 1fr [full-end]',
        ];
        $wrappers = [
            '%s',
            "@media screen and (min-width: 768px) {\n%s\n}",
            '@supports (display: grid) and (not (display: inline-grid)) { %s }',
            '@layer base { %s }',
        ];
        $statements = [
            '@import url(theme.css) screen;', '@import url("print.css") print;', '@charset "UTF-8";',
            '@namespace svg url(http://www.w3.org/2000/svg);', '/* comment */',
        ];
        $strayCharacters = ['(', ')', '{', '}', '[', ']', ';', ':', '"', "'", '\\', '/', '*', '!', '@', ',', 'é'];

        $random = new Randomizer(new Mt19937(self::FUZZ_SEED));
        $pick = static fn(array $items): mixed => $items[$random->getInt(0, count($items) - 1)];

        $snippets = [];
        for ($index = 0; $index < self::FUZZ_CASES; ++$index) {
            $parts = [];
            for ($rule = $random->getInt(1, 3); $rule > 0; --$rule) {
                $selectorList = [];
                for ($count = $random->getInt(1, 3); $count > 0; --$count) {
                    $selectorList[] = $pick($selectors);
                }
                $body = [];
                for ($count = $random->getInt(1, 4); $count > 0; --$count) {
                    $body[] = $pick($declarations);
                }
                $parts[] = sprintf(
                    $pick($wrappers),
                    implode(', ', $selectorList) . " {\n  " . implode(";\n  ", $body) . ";\n}",
                );
                if (0 === $random->getInt(0, 2)) {
                    $parts[] = $pick($statements);
                }
            }
            $snippet = implode("\n", $parts);

            if (0 === $random->getInt(0, 2)) {
                $snippet = substr($snippet, 0, $random->getInt(1, strlen($snippet)));
            }
            if (0 === $random->getInt(0, 5)) {
                $at = $random->getInt(0, strlen($snippet));
                $snippet = substr($snippet, 0, $at) . $pick($strayCharacters) . substr($snippet, $at);
            }

            $snippets[] = $snippet;
        }

        return $snippets;
    }

    /**
     * Parses every case in a child PHP process and fails if it does not finish in time.
     *
     * @param list<array{string, string}> $cases Language identifier and code
     * @param bool                        $tokens Whether each result lists the tokens
     *
     * @return list<array{code: string, roundTrip: bool, tokens: list<array{string, string}>}>
     */
    private function parseInChildProcess(array $cases, bool $tokens = true): array
    {
        $autoload = dirname(__DIR__, 3) . '/vendor/autoload.php';
        $script = <<<'PHP'
            require $argv[1];
            $results = [];
            foreach (json_decode(stream_get_contents(STDIN), true, flags: JSON_THROW_ON_ERROR) as [$language, $code]) {
                $stream = match ($language) {
                    'css' => (new Alto\Code\Highlight\Language\CssLanguage())->parse($code),
                    // A subclass whose string helper consumes nothing exercises the loop guards.
                    'css-stalling' => (new class extends Alto\Code\Highlight\Language\AbstractCssLanguage {
                        protected function parseQuotedString(string $code, int $position): string
                        {
                            return '';
                        }
                    })->parse($code),
                    default => (new Alto\Code\Highlight\CodeParser())->parse($code, $language),
                };
                $text = '';
                $tokens = [];
                foreach ($stream->getTokens() as $token) {
                    $text .= $token->text;
                    if ('1' === $argv[2]) {
                        $tokens[] = [$token->text, $token->scope->value];
                    }
                }
                $results[] = ['code' => $code, 'roundTrip' => $text === $code, 'tokens' => $tokens];
            }
            echo json_encode($results, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE);
            PHP;

        $process = proc_open(
            [PHP_BINARY, '-d', 'memory_limit=512M', '-r', $script, $autoload, $tokens ? '1' : '0'],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
            $pipes,
        );
        self::assertIsResource($process, 'Unable to start a child PHP process.');

        fwrite($pipes[0], json_encode($cases, JSON_THROW_ON_ERROR));
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout = '';
        $stderr = '';
        $deadline = microtime(true) + self::TIME_LIMIT_SECONDS;
        do {
            $stdout .= (string) stream_get_contents($pipes[1]);
            $stderr .= (string) stream_get_contents($pipes[2]);
            $status = proc_get_status($process);
            if ($status['running'] && microtime(true) > $deadline) {
                proc_terminate($process, 9);
                proc_close($process);
                self::fail(sprintf('The CSS parser did not finish within %d seconds.', self::TIME_LIMIT_SECONDS));
            }
            if ($status['running']) {
                usleep(10_000);
            }
        } while ($status['running']);

        $stdout .= (string) stream_get_contents($pipes[1]);
        $stderr .= (string) stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        self::assertSame(0, $status['exitcode'], 'The child process failed: ' . $stderr);

        /** @var list<array{code: string, roundTrip: bool, tokens: list<array{string, string}>}> $results */
        $results = json_decode($stdout, true, flags: JSON_THROW_ON_ERROR);
        self::assertCount(count($cases), $results);

        return $results;
    }
}
