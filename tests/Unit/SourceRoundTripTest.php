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

namespace Alto\Code\Highlight\Tests\Unit;

use Alto\Code\Highlight\CodeParser;
use Alto\Code\Highlight\Language\LanguageInterface;
use Alto\Code\Highlight\Language\Languages;
use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Parser\TokenPositions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Checks every fixture and example input of every registered language: the
 * token texts rebuild the input exactly, and each token position points at its
 * text in the input passed to CodeParser::parse().
 */
#[CoversClass(TokenPositions::class)]
final class SourceRoundTripTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../..';

    /**
     * Inputs whose token texts do not rebuild the source yet, keyed by path,
     * with the branch that fixes them and the lost bytes. Remove an entry once
     * its fix is merged: the test fails while a listed input already
     * round-trips.
     */
    private const array KNOWN_FAILURES = [
        'tests/Language/csharp/comprehensive.cs' => 'csharp line 30, `@$"Path: {path}"` is emitted as `@$@"ath: {path}"`',
        'tests/Language/http/response.http' => 'http line 2, header parameter loses the space after ";"',
        'tests/Language/json/edge-cases.json' => 'json line 5, escaped quote desyncs the string lexer and drops 852 bytes',
        'tests/Language/markdown/full-coverage.md' => 'markdown line 21, the JavaScript lexer of an unclosed fence drops "##"',
        'tests/Language/ruby/comprehensive.rb' => 'ruby line 68, operator line loses the text after "/"',
        'tests/Language/ruby/more-edge-cases.rb' => 'ruby line 14, `/^anchors$/` loses the "$"',
        'tests/Language/rust/more-edge-cases.rs' => 'rust line 13, `br#"..."#` drops the "#" after "br"',
        'tests/Language/swift/comprehensive.swift' => 'swift line 53, operator "@" is dropped',
        'tests/Language/typescript/comprehensive.ts' => 'typescript line 125, template literal loses its opening backtick',
    ];

    /**
     * Seconds allowed to parse one input. Every input parses in milliseconds;
     * the limit turns a parser that loops into a failure instead of a frozen
     * suite.
     */
    private const int TIME_LIMIT = 5;

    #[DataProvider('provideInputs')]
    public function testTokenTextsRebuildTheInputAndPositionsPointIntoIt(string $language, string $path): void
    {
        $source = self::read($path);
        $stream = self::parseWithinTimeLimit(new CodeParser(), $source, $language, self::TIME_LIMIT, $path);
        $knownFailure = self::KNOWN_FAILURES[$path] ?? null;

        if (null === $knownFailure) {
            self::assertSame($source, $stream->toString(), sprintf('Token texts of %s do not rebuild the input.', $path));
        } else {
            self::assertNotSame(
                $source,
                $stream->toString(),
                sprintf('%s now round-trips (%s): remove it from KNOWN_FAILURES.', $path, $knownFailure),
            );
        }

        self::assertPositionsPointIntoSource($stream, $source, $path);
    }

    public function testAParserThatLoopsFailsInsteadOfFreezingTheSuite(): void
    {
        if (!function_exists('pcntl_alarm')) {
            self::markTestSkipped('The time limit requires the pcntl extension.');
        }

        $parser = new CodeParser(languages: [new class implements LanguageInterface {
            public function parse(string $code): ParsedStream
            {
                while ('' !== $code) {
                    usleep(1000);
                }

                return new ParsedStream([]);
            }

            public function getIdentifier(): string
            {
                return 'loop';
            }
        }]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Parsing loop.txt did not finish within 1 s.');

        self::parseWithinTimeLimit($parser, 'x', 'loop', 1, 'loop.txt');
    }

    public function testInputsCoverEveryRegisteredLanguage(): void
    {
        $registered = array_map(
            static fn(LanguageInterface $language): string => $language->getIdentifier(),
            Languages::getDefaultLanguages(),
        );
        $covered = array_values(array_unique(array_column(self::provideInputs(), 0)));

        sort($registered);
        sort($covered);

        self::assertSame($registered, $covered);
    }

    public function testEveryKnownFailureIsAnInput(): void
    {
        self::assertSame([], array_values(array_diff(
            array_keys(self::KNOWN_FAILURES),
            array_column(self::provideInputs(), 1),
        )));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function provideInputs(): array
    {
        $inputs = [];
        $directories = glob(self::ROOT . '/tests/Language/*', GLOB_ONLYDIR);

        foreach (false === $directories ? [] : $directories as $directory) {
            $language = basename($directory);
            $files = scandir($directory);

            foreach (false === $files ? [] : $files as $file) {
                // A fixture input is the file that has an expected "<input>.html" rendering.
                if (!str_starts_with($file, '.') && is_file($directory . '/' . $file . '.html')) {
                    $path = 'tests/Language/' . $language . '/' . $file;
                    $inputs[$path] = [$language, $path];
                }
            }
        }

        /** @var list<array{id: string, source: string}> $catalog */
        $catalog = require self::ROOT . '/examples/catalog.php';

        foreach ($catalog as $entry) {
            $path = 'examples/' . $entry['source'];
            $inputs[$path] = [$entry['id'], $path];
        }

        ksort($inputs);

        return $inputs;
    }

    /**
     * Checks the tokens that match the source from its start, which is every
     * token for an input that round-trips.
     */
    private static function assertPositionsPointIntoSource(ParsedStream $stream, string $source, string $path): void
    {
        $offset = 0;
        $line = 1;
        $lineStart = 0;

        foreach ($stream->tokens as $index => $token) {
            $length = strlen($token->text);

            if (substr($source, $offset, $length) !== $token->text) {
                return;
            }

            $context = sprintf('%s, token #%d %s', $path, $index, json_encode($token->text));

            self::assertSame($offset, $token->offset, 'Offset of ' . $context);
            self::assertSame($line, $token->line, 'Line of ' . $context);
            self::assertSame($offset - $lineStart, $token->column, 'Column of ' . $context);

            for ($position = $offset; $position < $offset + $length; ++$position) {
                if ("\n" === $source[$position]) {
                    ++$line;
                    $lineStart = $position + 1;
                }
            }

            $offset += $length;
        }
    }

    /**
     * Parses the source, failing once the time limit is exceeded. Without the
     * pcntl extension, the source is parsed without a limit.
     */
    private static function parseWithinTimeLimit(CodeParser $parser, string $source, string $language, int $seconds, string $path): ParsedStream
    {
        if (!function_exists('pcntl_alarm')) {
            return $parser->parse($source, $language);
        }

        $asyncSignals = pcntl_async_signals(true);
        $previousHandler = pcntl_signal_get_handler(SIGALRM);
        pcntl_signal(SIGALRM, static function () use ($path, $seconds): never {
            throw new \RuntimeException(sprintf('Parsing %s did not finish within %d s.', $path, $seconds));
        });
        pcntl_alarm($seconds);

        try {
            return $parser->parse($source, $language);
        } finally {
            pcntl_alarm(0);
            pcntl_signal(SIGALRM, $previousHandler);
            pcntl_async_signals($asyncSignals);
        }
    }

    private static function read(string $path): string
    {
        $source = file_get_contents(self::ROOT . '/' . $path);
        self::assertIsString($source);

        return $source;
    }
}
