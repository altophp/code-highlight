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

namespace Alto\Code\Highlight\Ansi;

use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Scope;

/**
 * Render a parsed token stream as text with ANSI escape sequences.
 *
 * Every styled segment is closed with a reset before the next segment and
 * before each line break, so styles never leak into the following line or
 * into the text printed after the block.
 *
 * Control characters of the source (ESC, BEL, carriage return, C1 controls,
 * and the rest of the C0 range except tab and line feed) are removed, and
 * invalid UTF-8 is replaced, so the source cannot emit its own escape
 * sequences.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class AnsiRenderer
{
    private const string RESET = "\e[0m";

    private const string LINE_NUMBER_SGR = '2';

    private const string HIGHLIGHTED_LINE_NUMBER_SGR = '1';

    /**
     * @var array<string, string>
     */
    private array $sequences = [];

    public function __construct(
        private readonly AnsiTheme $theme,
        private readonly AnsiColorMode $colorMode = AnsiColorMode::TrueColor,
    ) {}

    /**
     * @param bool      $lineNumbers    Whether to prefix each line with its number
     * @param list<int> $highlightLines Line numbers to emphasize in the gutter (1-indexed)
     */
    public function render(ParsedStream $stream, bool $lineNumbers = false, array $highlightLines = []): string
    {
        $output = '';
        $currentLine = 1;

        if ($lineNumbers) {
            $output .= $this->formatLineNumber($currentLine, $highlightLines);
        }

        foreach ($stream->getTokens() as $token) {
            $sequence = $this->sequenceFor($token->getScope());

            foreach (explode("\n", self::sanitize($token->getText())) as $i => $lineContent) {
                if ($i > 0) {
                    $output .= "\n";
                    ++$currentLine;

                    if ($lineNumbers) {
                        $output .= $this->formatLineNumber($currentLine, $highlightLines);
                    }
                }

                if ('' === $lineContent) {
                    continue;
                }

                $output .= '' === $sequence ? $lineContent : $sequence . $lineContent . self::RESET;
            }
        }

        return $output;
    }

    /**
     * Remove terminal control characters and replace invalid UTF-8.
     *
     * Tab and line feed are preserved.
     */
    private static function sanitize(string $text): string
    {
        $text = (string) mb_scrub($text, 'UTF-8');

        return (string) preg_replace('/[\x00-\x08\x0B-\x1F\x7F\x{80}-\x{9F}]/u', '', $text);
    }

    private function sequenceFor(Scope $scope): string
    {
        if (Scope::Whitespace === $scope) {
            return '';
        }

        return $this->sequences[$scope->value] ??= $this->createSequence($scope);
    }

    private function createSequence(Scope $scope): string
    {
        $parameters = $this->theme->getStyle($scope)?->toSgrParameters($this->colorMode) ?? '';

        return '' === $parameters ? '' : "\e[" . $parameters . 'm';
    }

    /**
     * @param list<int> $highlightLines
     */
    private function formatLineNumber(int $lineNumber, array $highlightLines): string
    {
        $parameters = in_array($lineNumber, $highlightLines, true)
            ? self::HIGHLIGHTED_LINE_NUMBER_SGR
            : self::LINE_NUMBER_SGR;

        return sprintf("\e[%sm%4d%s ", $parameters, $lineNumber, self::RESET);
    }
}
