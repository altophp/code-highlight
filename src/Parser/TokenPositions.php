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

namespace Alto\Code\Highlight\Parser;

/**
 * Assigns source positions to the tokens of a parsed stream.
 *
 * Positions are derived from the token texts, which language parsers emit
 * contiguously and in source order: `offset` is the zero-based byte offset of
 * the token in the source, `line` is the one-based line number, and `column`
 * is the zero-based byte offset from the start of that line. Lines end with
 * "\n", so "\r\n" counts as one line break.
 *
 * Each token whose text matches the source at the running offset receives the
 * computed position. When a token text differs from the source, that token and
 * every following token keep the positions provided by the parser, so a
 * computed position always points at the token text in the source.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class TokenPositions
{
    public static function assign(ParsedStream $stream, string $source): ParsedStream
    {
        $tokens = $stream->tokens;
        $sourceLength = strlen($source);
        $offset = 0;
        $line = 1;
        $lineStart = 0;
        $changed = false;

        foreach ($tokens as $index => $token) {
            $length = strlen($token->text);

            if ($offset + $length > $sourceLength
                || ($length > 0 && 0 !== substr_compare($source, $token->text, $offset, $length))
            ) {
                break;
            }

            $column = $offset - $lineStart;

            if ($token->offset !== $offset || $token->line !== $line || $token->column !== $column) {
                $tokens[$index] = new ParsedToken(
                    text: $token->text,
                    scope: $token->scope,
                    type: $token->type,
                    offset: $offset,
                    line: $line,
                    column: $column,
                );
                $changed = true;
            }

            $lastLineBreak = strrpos($token->text, "\n");

            if (false !== $lastLineBreak) {
                $line += substr_count($token->text, "\n");
                $lineStart = $offset + $lastLineBreak + 1;
            }

            $offset += $length;
        }

        return $changed ? new ParsedStream($tokens) : $stream;
    }
}
