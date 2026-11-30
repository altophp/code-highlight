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

namespace Alto\Code\Highlight\Language;

use Alto\Code\Highlight\Parser\ParsedStream;
use Alto\Code\Highlight\Parser\ParsedToken;
use Alto\Code\Highlight\Scope;

/**
 * reStructuredText language parser.
 *
 * Handles the docutils and Sphinx markup used by Python, PHP, and Symfony
 * documentation.
 *
 * Supports:
 * - Section titles with an underline, or an overline and an underline
 * - Transitions, bullet lists, enumerated lists, field lists, and line blocks
 * - Inline markup: emphasis, strong emphasis, inline literals, interpreted
 *   text, roles (:ref:`target`), substitution references, and inline targets
 * - Hyperlink references, footnote and citation references
 * - Explicit markup: directives with arguments and options, hyperlink targets,
 *   footnotes, citations, substitution definitions, and comments
 * - Literal blocks introduced by "::", and doctest blocks
 * - Grid tables and simple tables
 *
 * The bodies of the code-block, code, sourcecode, and raw directives are
 * highlighted with the language named in the directive argument when
 * embedding is available.
 *
 * The parser is lenient: invalid input never throws, and every byte of the
 * source is preserved in the returned stream.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class RstLanguage implements LanguageInterface, EmbeddedLanguageCapable
{
    private const string ALNUM = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';

    /**
     * Characters joining the alphanumeric parts of a reference name.
     */
    private const string NAME_JOINERS = '-_.:+';

    /**
     * Characters allowed before an inline markup start-string.
     */
    private const string START_BOUNDARY = " \t\r\n-:/'\"<([{";

    /**
     * Characters allowed after an inline markup end-string.
     */
    private const string END_BOUNDARY = " \t\r\n-.,:;!?\\/'\")]}>";

    /**
     * Characters that may start inline markup or end a standalone reference.
     */
    private const string INLINE_STOP = "`*|[:\\_\n";

    private const string ADORNMENT_PATTERN = '/^([!-\/:-@\[-`{-~])\1*+[ \t]*$/';

    private const string GRID_BORDER_PATTERN = '/^\+(?:[-=]++\+)++[ \t]*$/';

    private const string SIMPLE_TABLE_BORDER_PATTERN = '/^(?:=++(?:[ \t]++=++)++|-++(?:[ \t]++-++)++)[ \t]*$/';

    private const string BULLET_PATTERN = '/^(?:\xE2\x80\xA2|\xE2\x80\xA3|\xE2\x81\x83)(?=[ \t]|$)/';

    private const string ENUMERATOR_PATTERN = '/^(?:\((?:\d+|[A-Za-z]|#|[ivxlcdm]+|[IVXLCDM]+)\)|(?:\d+|[A-Za-z]|#|[ivxlcdm]+|[IVXLCDM]+)[.)])(?=[ \t]|$)/';

    private const string FIELD_PATTERN = '/^:(?=[^\s:])(?:[^:\\\\\n]++|\\\\.)*+(?<=\S):(?=[ \t]|$)/';

    private const string TARGET_PATTERN = '/^_(?:`(?:[^`\\\\]++|\\\\.)++`|(?:[^:`\\\\]++|\\\\.)++)(?=:(?:[ \t]|$))/';

    private const string SUBSTITUTION_PATTERN = '/^\|(?=\S)[^|]*(?<=\S)\|(?=[ \t])/';

    private const string URI_PATTERN = '/\G(?:(?:https?|ftp):\/\/[^\s<>"`]*[^\s<>"`.,;:!?\')\]}]|mailto:[^\s<>"`@]+@[^\s<>"`]*[A-Za-z0-9])/i';

    /**
     * Directives whose body is literal text instead of reStructuredText.
     */
    private const array LITERAL_DIRECTIVES = ['code-block', 'code', 'sourcecode', 'raw', 'math'];

    /**
     * Directives whose argument names the language of the body.
     */
    private const array CODE_DIRECTIVES = ['code-block', 'code', 'sourcecode', 'raw'];

    private string $code = '';

    private int $length = 0;

    /**
     * Offset of the first byte not yet emitted.
     */
    private int $cursor = 0;

    /**
     * Start offset of the whitespace not yet emitted, or -1.
     */
    private int $whitespaceStart = -1;

    /**
     * Start offset of each line.
     *
     * @var list<int>
     */
    private array $lineStarts = [];

    /**
     * End offset of each line, line break excluded.
     *
     * @var list<int>
     */
    private array $lineEnds = [];

    private int $lineCount = 0;

    /**
     * Scope of plain text inside inline markup: MarkupText, or SectionName in a title.
     */
    private Scope $textScope = Scope::MarkupText;

    /**
     * @var list<ParsedToken>
     */
    private array $tokens = [];

    /**
     * Per end-string search state: [from, offset of the first valid end at or after from, or -1].
     *
     * @var array<string, array{int, int}>
     */
    private array $endCache = [];

    private EmbeddedLanguageContext $context;

    public function __construct()
    {
        $this->context = EmbeddedLanguageContext::disabled();
    }

    public function getIdentifier(): string
    {
        return 'rst';
    }

    public function parse(string $code): ParsedStream
    {
        return $this->parseWithEmbedding($code, EmbeddedLanguageContext::disabled());
    }

    public function parseWithEmbedding(string $code, EmbeddedLanguageContext $context): ParsedStream
    {
        $this->code = $code;
        $this->length = strlen($code);
        $this->cursor = 0;
        $this->whitespaceStart = -1;
        $this->tokens = [];
        $this->context = $context;
        $this->splitLines();

        $inGridTable = false;
        $line = 0;

        while ($line < $this->lineCount) {
            $line = max($this->parseBlock($line, $inGridTable), $line + 1);
        }

        // The stream always covers the whole input.
        $this->emitTo($this->length, Scope::MarkupText);
        $this->flushWhitespace();

        $tokens = $this->tokens;
        $this->tokens = [];
        $this->code = '';
        $this->lineStarts = [];
        $this->lineEnds = [];
        $this->endCache = [];
        $this->context = EmbeddedLanguageContext::disabled();

        return new ParsedStream($tokens);
    }

    private function splitLines(): void
    {
        $this->lineStarts = [];
        $this->lineEnds = [];
        $start = 0;

        while (false !== ($newline = strpos($this->code, "\n", $start))) {
            $this->lineStarts[] = $start;
            $this->lineEnds[] = $newline > $start && "\r" === $this->code[$newline - 1] ? $newline - 1 : $newline;
            $start = $newline + 1;
        }

        if ($start < $this->length) {
            $this->lineStarts[] = $start;
            $this->lineEnds[] = $this->length;
        }

        $this->lineCount = count($this->lineStarts);
    }

    /**
     * Parse the block starting at the given line and return the next line to parse.
     */
    private function parseBlock(int $line, bool &$inGridTable): int
    {
        $text = $this->lineText($line);
        $stripped = ltrim($text, " \t");

        if ('' === $stripped) {
            $inGridTable = false;
            $this->finishLine($line);

            return $line + 1;
        }

        $indent = strlen($text) - strlen($stripped);
        $contentStart = $this->lineStarts[$line] + $indent;

        if ($inGridTable && ('|' === $stripped[0] || '+' === $stripped[0])) {
            $this->parseGridRow($line, $contentStart);

            return $line + 1;
        }

        $inGridTable = false;

        if (null !== ($next = $this->parseSectionTitle($line, $text, $indent))) {
            return $next;
        }

        [$kind, $marker] = $this->classify($stripped);

        if ('explicit' === $kind) {
            return $this->parseExplicitMarkup($line, $contentStart, $indent);
        }

        if (0 === $indent && $this->adornmentLength($text) >= 4) {
            // Transition.
            $this->emitLine($line, Scope::Punctuation);

            return $line + 1;
        }

        $this->emitTo($contentStart, Scope::Whitespace);

        switch ($kind) {
            case 'grid':
                $inGridTable = true;
                // no break
            case 'simple':
                $this->emitLine($line, Scope::Punctuation);

                return $line + 1;

            case 'doctest':
                return $this->parseDoctestBlock($line);

            case 'anonymous':
                $this->emitTo($contentStart + $marker, Scope::Punctuation);
                $this->skipInlineWhitespace($line);
                $this->emitRestOfLine($line, Scope::AttributeValue);

                return $line + 1;

            case 'line':
            case 'field':
            case 'list':
                $this->emitTo($contentStart + $marker, match ($kind) {
                    'line' => Scope::Punctuation,
                    'field' => Scope::AttributeName,
                    default => Scope::TagName,
                });
                $this->skipInlineWhitespace($line);

                return $this->parseParagraph($line, $this->cursor, $indent);
        }

        return $this->parseParagraph($line, $contentStart, $indent);
    }

    /**
     * Identify the block a non-blank line starts, from its text without indentation.
     *
     * @return array{?string, int} The block kind, or null for a paragraph, and the marker length
     */
    private function classify(string $stripped): array
    {
        $length = strlen($stripped);
        $first = $stripped[0];
        $second = $stripped[1] ?? ' ';

        switch ($first) {
            case '.':
                return '.' === $second && (2 === $length || ' ' === $stripped[2] || "\t" === $stripped[2]) ? ['explicit', 2] : [null, 0];

            case '+':
                if ('-' === $second || '=' === $second) {
                    return 1 === preg_match(self::GRID_BORDER_PATTERN, $stripped) ? ['grid', 0] : [null, 0];
                }

                break;

            case '=':
            case '-':
                if (1 === preg_match(self::SIMPLE_TABLE_BORDER_PATTERN, $stripped)) {
                    return ['simple', 0];
                }

                break;

            case '>':
                return str_starts_with($stripped, '>>>') && (3 === $length || ' ' === $stripped[3] || "\t" === $stripped[3]) ? ['doctest', 0] : [null, 0];

            case '|':
                return ' ' === $second || "\t" === $second ? ['line', 1] : [null, 0];

            case ':':
                return 1 === preg_match(self::FIELD_PATTERN, $stripped, $match) ? ['field', strlen($match[0])] : [null, 0];

            case '_':
                return '_' === $second && $length > 3 && (' ' === $stripped[2] || "\t" === $stripped[2]) ? ['anonymous', 2] : [null, 0];
        }

        if ('-' === $first || '+' === $first || '*' === $first) {
            return ' ' === $second || "\t" === $second ? ['list', 1] : [null, 0];
        }

        if ("\xE2" === $first && 1 === preg_match(self::BULLET_PATTERN, $stripped, $match)) {
            return ['list', strlen($match[0])];
        }

        if ('(' === $first || '#' === $first || ctype_alnum($first)) {
            $offset = '(' === $first ? 1 : 0;
            $offset += strspn($stripped, self::ALNUM . '#', $offset, 12);

            if ($offset < $length && ('.' === $stripped[$offset] || ')' === $stripped[$offset])
                && 1 === preg_match(self::ENUMERATOR_PATTERN, $stripped, $match)) {
                return ['list', strlen($match[0])];
            }
        }

        return [null, 0];
    }

    /**
     * Parse a title with an underline, or with an overline and an underline.
     *
     * Returns null when the line does not start a section title.
     */
    private function parseSectionTitle(int $line, string $text, int $indent): ?int
    {
        $overline = 0 === $indent ? $this->adornmentLength($text) : 0;

        if ($overline >= 2 && $line + 2 < $this->lineCount
            && !$this->isBlank($line + 1)
            && 0 === $this->adornmentLength($this->lineText($line + 1))
            && $this->adornmentLength($underline = $this->lineText($line + 2)) > 0
            && $text[0] === $underline[0]) {
            // The overline and the underline are part of the title.
            $this->emitLine($line, Scope::SectionName);
            $this->emitTitle($line + 1);
            $this->emitLine($line + 2, Scope::SectionName);

            return $line + 3;
        }

        if (0 !== $indent || $overline > 0 || $line + 1 >= $this->lineCount
            || (str_starts_with($text, '..') && (2 === strlen($text) || ctype_space($text[2])))) {
            return null;
        }

        $underlineText = rtrim($this->lineText($line + 1));
        $underline = $this->adornmentLength($underlineText);

        if ($underline < 2 || '..' === $underlineText || '::' === $underlineText
            || ($underline < 4 && $underline < strlen(rtrim($text)))) {
            return null;
        }

        $this->emitTitle($line);
        $this->emitLine($line + 1, Scope::SectionName);

        return $line + 2;
    }

    /**
     * Emit a title line: inline markup keeps its scope, the rest of the text is the section name.
     */
    private function emitTitle(int $line): void
    {
        $this->emitTo($this->lineStarts[$line] + $this->indentOf($line), Scope::Whitespace);
        $this->textScope = Scope::SectionName;
        $this->parseInline($this->cursor, $this->trimmedLineEnd($line));
        $this->textScope = Scope::MarkupText;
        $this->finishLine($line);
    }

    /**
     * Parse a block starting with "..": a directive, a hyperlink target, a
     * footnote or citation, a substitution definition, or a comment.
     */
    private function parseExplicitMarkup(int $line, int $contentStart, int $indent): int
    {
        $lineEnd = $this->lineEnds[$line];
        $afterDots = $contentStart + 2;
        $restStart = $afterDots + strspn($this->code, " \t", $afterDots, $lineEnd - $afterDots);
        $rest = substr($this->code, $restStart, $lineEnd - $restStart);

        $label = $this->footnoteLabelEnd($restStart, $lineEnd);

        if (null !== $label && ($label === $lineEnd || ' ' === $this->code[$label] || "\t" === $this->code[$label])) {
            $this->emitExplicitStart($contentStart, $restStart);
            $this->emitEnclosed($restStart + 1, $label - 1, $label, Scope::AttributeName);
            $this->skipInlineWhitespace($line);

            return $this->parseParagraph($line, $this->cursor, $indent);
        }

        if (1 === preg_match(self::TARGET_PATTERN, $rest, $match)) {
            $nameEnd = $restStart + strlen($match[0]);
            $this->emitExplicitStart($contentStart, $restStart);

            if ('__' === $match[0]) {
                // Anonymous target.
                $this->emitTo($nameEnd, Scope::Punctuation);
            } else {
                $this->emitTo($restStart + 1, Scope::Punctuation);
                $this->emitName($nameEnd, Scope::AttributeName);
            }

            $this->emitTo($nameEnd + 1, Scope::Punctuation);
            $this->skipInlineWhitespace($line);
            $this->emitRestOfLine($line, Scope::AttributeValue);

            return $line + 1;
        }

        $nameStart = $restStart;
        $substitutionEnd = $restStart;

        if (1 === preg_match(self::SUBSTITUTION_PATTERN, $rest, $match)) {
            $substitutionEnd = $restStart + strlen($match[0]);
            $nameStart = $substitutionEnd + strspn($this->code, " \t", $substitutionEnd, $lineEnd - $substitutionEnd);
        }

        $nameEnd = $this->nameEnd($nameStart, $lineEnd);

        if ($nameEnd === $nameStart || '::' !== substr($this->code, $nameEnd, 2)
            || ($nameEnd + 2 < $lineEnd && ' ' !== $this->code[$nameEnd + 2] && "\t" !== $this->code[$nameEnd + 2])) {
            return $this->parseComment($line, $indent, $restStart === $lineEnd);
        }

        $this->emitExplicitStart($contentStart, $restStart);

        if ($substitutionEnd > $restStart) {
            $this->emitEnclosed($restStart + 1, $substitutionEnd - 1, $substitutionEnd, Scope::Variable);
        }

        $this->emitTo($nameStart, Scope::Whitespace);

        return $this->parseDirective($line, $indent, $nameEnd);
    }

    private function emitExplicitStart(int $contentStart, int $restStart): void
    {
        $this->emitTo($contentStart, Scope::Whitespace);
        $this->emitTo($contentStart + 2, Scope::Punctuation);
        $this->emitTo($restStart, Scope::Whitespace);
    }

    /**
     * Parse a directive whose name ends at $nameEnd, the cursor being on its first character.
     */
    private function parseDirective(int $line, int $indent, int $nameEnd): int
    {
        $directive = strtolower(substr($this->code, $this->cursor, $nameEnd - $this->cursor));
        $this->emitTo($nameEnd, Scope::Keyword);
        $this->emitTo($nameEnd + 2, Scope::Punctuation);
        $this->skipInlineWhitespace($line);

        if ('replace' === $directive) {
            return $this->parseParagraph($line, $this->cursor, $indent);
        }

        $argument = substr($this->code, $this->cursor, $this->trimmedLineEnd($line) - $this->cursor);
        $this->emitRestOfLine($line, Scope::AttributeValue);

        if (!in_array($directive, self::LITERAL_DIRECTIVES, true)) {
            // The body is reStructuredText, parsed block by block like the rest of the document.
            return $line + 1;
        }

        // Options: indented field lines right after the directive line.
        $next = $line + 1;

        while ($next < $this->lineCount && !$this->isBlank($next) && $this->indentOf($next) > $indent
            && 1 === preg_match(self::FIELD_PATTERN, ltrim($this->lineText($next), " \t"), $match)) {
            $this->emitTo($this->lineStarts[$next] + $this->indentOf($next), Scope::Whitespace);
            $this->emitTo($this->cursor + strlen($match[0]), Scope::AttributeName);
            $this->skipInlineWhitespace($next);
            $this->parseInline($this->cursor, $this->trimmedLineEnd($next));
            $this->finishLine($next);
            ++$next;
        }

        $end = $this->indentedBlockEnd($next, $indent);
        $language = '';

        if (in_array($directive, self::CODE_DIRECTIVES, true)) {
            $language = (string) strtok($argument, " \t");
        }

        $this->emitBody($next, $end, $language);

        return max($next, $end);
    }

    /**
     * Emit the lines of a literal body, through the embedded language when possible.
     */
    private function emitBody(int $first, int $end, string $language): void
    {
        while ($first < $end && $this->isBlank($first)) {
            $this->finishLine($first);
            ++$first;
        }

        if ($first >= $end) {
            return;
        }

        if ('' !== $language && $this->context->supportsEmbedding()) {
            $start = $this->lineStarts[$first];
            $stop = $this->lineEnds[$end - 1];
            $content = substr($this->code, $start, $stop - $start);
            $stream = $this->context->parseEmbedded($language, $content);

            $tokens = $stream->getTokens();

            // An unknown language comes back as one string token: keep the literal body instead.
            // Also fall back when the embedded stream would break the round trip.
            if ((1 !== count($tokens) || Scope::String !== $tokens[0]->getScope()) && $stream->toString() === $content) {
                $this->flushWhitespace();

                foreach ($tokens as $token) {
                    $this->tokens[] = $token;
                }

                $this->cursor = $stop;
                $this->finishLine($end - 1);

                return;
            }
        }

        $this->emitLines($first, $end, Scope::String);
    }

    private function parseComment(int $line, int $indent, bool $empty): int
    {
        $this->emitLine($line, Scope::Comment);

        // A lone ".." followed by a blank line is an empty comment.
        if ($empty && ($line + 1 >= $this->lineCount || $this->isBlank($line + 1))) {
            return $line + 1;
        }

        $end = $this->indentedBlockEnd($line + 1, $indent);
        $this->emitLines($line + 1, $end, Scope::Comment);

        return max($line + 1, $end);
    }

    private function parseDoctestBlock(int $line): int
    {
        $end = $line + 1;

        while ($end < $this->lineCount && !$this->isBlank($end)) {
            ++$end;
        }

        $this->emitLines($line, $end, Scope::String);

        return $end;
    }

    private function parseGridRow(int $line, int $contentStart): void
    {
        $this->emitTo($contentStart, Scope::Whitespace);
        $end = $this->trimmedLineEnd($line);

        if (1 === preg_match(self::GRID_BORDER_PATTERN, substr($this->code, $contentStart, $end - $contentStart))) {
            $this->emitTo($end, Scope::Punctuation);
            $this->finishLine($line);

            return;
        }

        while ($this->cursor < $end) {
            $separator = strpos($this->code, '|', $this->cursor);

            if (false === $separator || $separator >= $end) {
                $this->parseTrimmedInline($this->cursor, $end);

                break;
            }

            $this->parseTrimmedInline($this->cursor, $separator);
            $this->emitTo($separator + 1, Scope::Punctuation);
        }

        $this->finishLine($line);
    }

    /**
     * Parse a paragraph: inline text from $start to the end of the line,
     * plus the continuation lines, then the literal block it introduces.
     */
    private function parseParagraph(int $line, int $start, int $indent): int
    {
        $last = $line;

        while ($last + 1 < $this->lineCount && !$this->endsParagraph($last + 1)) {
            ++$last;
        }

        $end = $this->trimmedLineEnd($last);
        $literal = $end - 2 >= $start && '::' === substr($this->code, $end - 2, 2);

        if ($literal) {
            $textEnd = $end - 2;

            while ($textEnd > $start && (' ' === $this->code[$textEnd - 1] || "\t" === $this->code[$textEnd - 1])) {
                --$textEnd;
            }

            $this->parseInline($start, $textEnd);
            $this->emitTo($end - 2, Scope::Whitespace);
            $this->emitTo($end, Scope::Punctuation);
        } else {
            $this->parseInline($start, $end);
        }

        $this->finishLine($last);
        $next = $last + 1;

        if (!$literal) {
            return $next;
        }

        $blockEnd = $this->indentedBlockEnd($next, $indent);
        $this->emitBody($next, $blockEnd, '');

        return max($next, $blockEnd);
    }

    private function endsParagraph(int $line): bool
    {
        $text = $this->lineText($line);
        $stripped = ltrim($text, " \t");

        if ('' === $stripped) {
            return true;
        }

        if (strlen($text) === strlen($stripped) && !ctype_alnum($text[0]) && $this->adornmentLength($text) > 0) {
            return true;
        }

        return null !== $this->classify($stripped)[0];
    }

    /**
     * Return the line after an indented block: the following lines that are
     * blank or indented deeper than $indent, trailing blank lines excluded.
     */
    private function indentedBlockEnd(int $line, int $indent): int
    {
        $end = $line;
        $scan = $line;

        while ($scan < $this->lineCount) {
            if ($this->isBlank($scan)) {
                ++$scan;

                continue;
            }

            if ($this->indentOf($scan) <= $indent) {
                break;
            }

            $end = ++$scan;
        }

        return $end;
    }

    /**
     * Parse inline markup between two offsets.
     */
    private function parseInline(int $start, int $end): void
    {
        $this->endCache = [];
        $position = $start;

        while ($position < $end) {
            $position += strcspn($this->code, self::INLINE_STOP, $position, $end - $position);

            if ($position >= $end) {
                break;
            }

            $char = $this->code[$position];

            if ("\n" === $char) {
                ++$position;

                continue;
            }

            if ('\\' === $char) {
                $position = min($position + 2, $end);

                continue;
            }

            $next = $this->matchInline($position, $start, $end);

            if (null !== $next) {
                $position = $next;

                continue;
            }

            // An unmatched start-string is plain text; "``" and "**" stay together.
            $position += $position + 1 < $end && $char === $this->code[$position + 1] && ('`' === $char || '*' === $char) ? 2 : 1;
        }

        $this->flushText($end);
    }

    /**
     * Try to match inline markup at $position. Returns the offset after the
     * emitted tokens, or null when nothing matches.
     */
    private function matchInline(int $position, int $start, int $end): ?int
    {
        $char = $this->code[$position];

        // Standalone references (name_) and URIs end at $position: they have their own boundary checks.
        if ('_' === $char && '`' !== ($this->code[$position + 1] ?? '')) {
            return $this->matchNameReference($position, $start, $end);
        }

        if (':' === $char && null !== ($uri = $this->skipUri($position, $start, $end))) {
            return $uri;
        }

        if ($position > $start && !str_contains(self::START_BOUNDARY, $this->code[$position - 1])) {
            return null;
        }

        switch ($char) {
            case '`':
                return '`' === ($this->code[$position + 1] ?? '')
                    ? $this->matchDelimited($position, $end, '``', Scope::String, false)
                    : $this->matchInterpreted($position, $end);

            case '*':
                return '*' === ($this->code[$position + 1] ?? '')
                    ? $this->matchDelimited($position, $end, '**', Scope::Keyword)
                    : $this->matchDelimited($position, $end, '*', Scope::Keyword);

            case '|':
                $close = $this->findEnd('|', $position, $end);

                if (null === $close) {
                    return null;
                }

                $stop = $this->referenceSuffixEnd($close + 1, $end) ?? $close + 1;
                $this->flushText($position);
                $this->emitEnclosed($position + 1, $close, $stop, Scope::Variable);

                return $stop;

            case ':':
                $role = $this->roleEnd($position, $end);

                if (null === $role || '`' !== ($this->code[$role] ?? '')) {
                    return null;
                }

                $close = $this->findEnd('`', $role, $end);

                if (null === $close) {
                    return null;
                }

                $this->flushText($position);
                $this->emitTo($role, Scope::FunctionCall);
                $this->emitInterpretedText($close, $close + 1);

                return $close + 1;

            case '_':
                // Inline internal target: _`name`.
                $close = $this->findEnd('`', $position + 1, $end);

                if (null === $close) {
                    return null;
                }

                $this->flushText($position);
                $this->emitTo($position + 1, Scope::Punctuation);
                $this->emitName($close + 1, Scope::AttributeName);

                return $close + 1;

            case '[':
                $label = $this->footnoteLabelEnd($position, $end);

                if (null === $label || $label >= $end || '_' !== $this->code[$label] || !$this->isEndBoundary($label + 1, $end)) {
                    return null;
                }

                $this->flushText($position);
                $this->emitEnclosed($position + 1, $label - 1, $label + 1, Scope::AttributeValue);

                return $label + 1;
        }

        return null;
    }

    /**
     * Match a standalone hyperlink reference (name_ or name__) whose suffix starts at $position.
     */
    private function matchNameReference(int $position, int $start, int $end): ?int
    {
        $stop = $this->referenceSuffixEnd($position, $end);
        $limit = max($start, $this->cursor);

        if (null === $stop || $position <= $limit || !ctype_alnum($this->code[$position - 1])) {
            return null;
        }

        // Walk back over the name: alphanumeric runs joined by single joiner characters.
        $nameStart = $position - 1;

        while (true) {
            while ($nameStart > $limit && ctype_alnum($this->code[$nameStart - 1])) {
                --$nameStart;
            }

            if ($nameStart - 2 >= $limit && str_contains(self::NAME_JOINERS, $this->code[$nameStart - 1])
                && ctype_alnum($this->code[$nameStart - 2])) {
                $nameStart -= 2;

                continue;
            }

            break;
        }

        if ($nameStart > $start && !str_contains(self::START_BOUNDARY, $this->code[$nameStart - 1])) {
            return null;
        }

        $this->flushText($nameStart);
        $this->emitTo($position, Scope::AttributeValue);
        $this->emitTo($stop, Scope::Punctuation);

        return $stop;
    }

    /**
     * Skip a standalone URI whose scheme ends at the colon at $position.
     */
    private function skipUri(int $position, int $start, int $end): ?int
    {
        if ('/' !== ($this->code[$position + 1] ?? '') && 'mailto' !== strtolower(substr($this->code, max(0, $position - 6), 6))) {
            return null;
        }

        $limit = max($start, $this->cursor);
        $schemeStart = $position;

        while ($schemeStart > $limit && $position - $schemeStart < 6 && ctype_alpha($this->code[$schemeStart - 1])) {
            --$schemeStart;
        }

        if ($schemeStart === $position
            || ($schemeStart > $start && !str_contains(self::START_BOUNDARY, $this->code[$schemeStart - 1]))
            || 1 !== preg_match(self::URI_PATTERN, $this->code, $match, 0, $schemeStart)) {
            return null;
        }

        // A standalone URI stays plain text; matching it only keeps its characters out of inline markup.
        $stop = min($schemeStart + strlen($match[0]), $end);
        $this->flushText($stop);

        return $stop;
    }

    /**
     * Match markup closed by the same delimiter: inline literals and emphasis.
     *
     * With $split, the delimiters are punctuation and the content has $scope; otherwise the
     * whole span has $scope, like the quotes of a string.
     */
    private function matchDelimited(int $position, int $end, string $delimiter, Scope $scope, bool $split = true): ?int
    {
        $close = $this->findEnd($delimiter, $position, $end);

        if (null === $close) {
            return null;
        }

        $stop = $close + strlen($delimiter);
        $this->flushText($position);

        if ($split) {
            $this->emitEnclosed($position + strlen($delimiter), $close, $stop, $scope);
        } else {
            $this->emitTo($stop, $scope);
        }

        return $stop;
    }

    /**
     * Match interpreted text with an optional role suffix, or a phrase reference.
     */
    private function matchInterpreted(int $position, int $end): ?int
    {
        $close = $this->findEnd('`', $position, $end);

        if (null === $close) {
            return null;
        }

        $stop = $close + 1;
        $this->flushText($position);
        $reference = $this->referenceSuffixEnd($stop, $end);
        $this->emitInterpretedText($close, $reference ?? $stop);

        if (null !== $reference) {
            return $reference;
        }

        $role = $this->roleEnd($stop, $end);

        if (null !== $role && $this->isEndBoundary($role, $end)) {
            $this->emitTo($role, Scope::FunctionCall);

            return $role;
        }

        return $stop;
    }

    /**
     * Return the offset after a ":role:" starting at $position, or null.
     */
    private function roleEnd(int $position, int $end): ?int
    {
        if ($position >= $end || ':' !== $this->code[$position]) {
            return null;
        }

        $nameEnd = $this->nameEnd($position + 1, $end);

        return $nameEnd > $position + 1 && $nameEnd < $end && ':' === $this->code[$nameEnd] ? $nameEnd + 1 : null;
    }

    /**
     * Return the offset after a footnote or citation label ("[1]", "[#]",
     * "[#name]", "[*]", "[CIT2002]") starting at $position, or null.
     */
    private function footnoteLabelEnd(int $position, int $end): ?int
    {
        if ($position + 2 >= $end || '[' !== $this->code[$position]) {
            return null;
        }

        $offset = $position + 1;
        $char = $this->code[$offset];

        if ('#' === $char) {
            $offset = $this->nameEnd($offset + 1, $end);
        } elseif ('*' === $char) {
            ++$offset;
        } else {
            $offset = $this->nameEnd($offset, $end);

            if ($offset === $position + 1) {
                return null;
            }
        }

        return $offset < $end && ']' === $this->code[$offset] ? $offset + 1 : null;
    }

    /**
     * Return the offset after a reference name starting at $position: alphanumeric
     * runs joined by single "-", "_", ".", ":", or "+" characters.
     */
    private function nameEnd(int $position, int $end): int
    {
        $offset = $position + strspn($this->code, self::ALNUM, $position, max(0, $end - $position));

        if ($offset === $position) {
            return $position;
        }

        while ($offset + 1 < $end && str_contains(self::NAME_JOINERS, $this->code[$offset]) && ctype_alnum($this->code[$offset + 1])) {
            $offset += 1 + strspn($this->code, self::ALNUM, $offset + 1, $end - $offset - 1);
        }

        return $offset;
    }

    /**
     * Return the offset after a "_" or "__" reference suffix at $offset, or null.
     */
    private function referenceSuffixEnd(int $offset, int $end): ?int
    {
        if ($offset >= $end || '_' !== $this->code[$offset]) {
            return null;
        }

        $stop = $offset + 1;

        if ($stop < $end && '_' === $this->code[$stop]) {
            ++$stop;
        }

        return $this->isEndBoundary($stop, $end) ? $stop : null;
    }

    /**
     * Find the closing $delimiter of markup opened at $open.
     *
     * The opening must be followed by a non-whitespace character, and the
     * closing preceded by one, with at least one character in between.
     * Results are cached per delimiter: offsets only grow while one inline
     * span is parsed, so each byte is scanned at most once per delimiter.
     */
    private function findEnd(string $delimiter, int $open, int $end): ?int
    {
        $length = strlen($delimiter);
        $contentStart = $open + $length;

        if ($contentStart >= $end || ctype_space($this->code[$contentStart])) {
            return null;
        }

        // A start-string between matching quotes or brackets, like '*' or (*), is not markup.
        if ($open > 0 && false !== ($pair = strpos("'\"<([{", $this->code[$open - 1]))
            && "'\">)]}"[$pair] === $this->code[$contentStart]) {
            return null;
        }

        $from = $contentStart + 1;

        if (isset($this->endCache[$delimiter])) {
            [$cachedFrom, $found] = $this->endCache[$delimiter];

            if ($from >= $cachedFrom && (-1 === $found || $found >= $from)) {
                return -1 === $found ? null : $found;
            }
        }

        // Interpreted text and substitution references may be followed by a reference suffix.
        $suffix = '`' === $delimiter || '|' === $delimiter;
        $scan = $from;
        $found = -1;

        while (false !== ($candidate = strpos($this->code, $delimiter, $scan)) && $candidate + $length <= $end) {
            $before = $this->code[$candidate - 1];
            $after = $candidate + $length;

            if (!ctype_space($before) && '\\' !== $before
                && ($this->isEndBoundary($after, $end) || ($suffix && '_' === $this->code[$after]))) {
                $found = $candidate;

                break;
            }

            $scan = $candidate + 1;
        }

        $this->endCache[$delimiter] = [$from, $found];

        return -1 === $found ? null : $found;
    }

    /**
     * Emit interpreted text or a phrase reference from its opening backquote at the cursor:
     * the backquotes and a reference suffix as punctuation, an embedded "<target>" split out.
     */
    private function emitInterpretedText(int $close, int $stop): void
    {
        $this->emitTo($this->cursor + 1, Scope::Punctuation);
        $text = substr($this->code, $this->cursor, $close - $this->cursor);
        $open = strrpos($text, '<');

        if (false !== $open && str_ends_with($text, '>') && strlen($text) - $open > 2
            && (0 === $open || ctype_space($text[$open - 1]))) {
            $open += $this->cursor;
            $labelEnd = $open;

            while ($labelEnd > $this->cursor && ctype_space($this->code[$labelEnd - 1])) {
                --$labelEnd;
            }

            $this->emitTo($labelEnd, Scope::AttributeValue);
            $this->emitTo($open, Scope::Whitespace);
            $this->emitEnclosed($open + 1, $close - 1, $close, Scope::AttributeValue);
        }

        $this->emitTo($close, Scope::AttributeValue);
        $this->emitTo($stop, Scope::Punctuation);
    }

    /**
     * Emit a reference name ending at $end, its enclosing backquotes as punctuation.
     */
    private function emitName(int $end, Scope $scope): void
    {
        if ($end - $this->cursor > 2 && '`' === $this->code[$this->cursor] && '`' === $this->code[$end - 1]) {
            $this->emitEnclosed($this->cursor + 1, $end - 1, $end, $scope);

            return;
        }

        $this->emitTo($end, $scope);
    }

    /**
     * Emit markup from its start-string at the cursor: the start-string and the end-string
     * as punctuation, the content between $contentStart and $contentEnd with $scope.
     */
    private function emitEnclosed(int $contentStart, int $contentEnd, int $stop, Scope $scope): void
    {
        $this->emitTo($contentStart, Scope::Punctuation);
        $this->emitTo($contentEnd, $scope);
        $this->emitTo($stop, Scope::Punctuation);
    }

    private function isEndBoundary(int $offset, int $end): bool
    {
        return $offset >= $end || str_contains(self::END_BOUNDARY, $this->code[$offset]);
    }

    /**
     * Parse inline text with its surrounding whitespace emitted as whitespace.
     */
    private function parseTrimmedInline(int $start, int $end): void
    {
        $left = $start + strspn($this->code, " \t", $start, $end - $start);
        $right = $end;

        while ($right > $left && (' ' === $this->code[$right - 1] || "\t" === $this->code[$right - 1])) {
            --$right;
        }

        $this->emitTo($left, Scope::Whitespace);
        $this->parseInline($left, $right);
        $this->emitTo($end, Scope::Whitespace);
    }

    /**
     * Emit pending plain text up to $offset. Line breaks and the indentation
     * that follows them are emitted as whitespace.
     */
    private function flushText(int $offset): void
    {
        while ($this->cursor < $offset) {
            $newline = strpos($this->code, "\n", $this->cursor);

            if (false === $newline || $newline >= $offset) {
                $this->emitTo($offset, $this->textScope);

                return;
            }

            $textEnd = $newline;

            while ($textEnd > $this->cursor && str_contains(" \t\r", $this->code[$textEnd - 1])) {
                --$textEnd;
            }

            $this->emitTo($textEnd, $this->textScope);
            $this->emitTo(min($offset, $newline + 1 + strspn($this->code, " \t", $newline + 1)), Scope::Whitespace);
        }
    }

    /**
     * Emit each line of a range with one scope, indentation and line breaks as whitespace.
     */
    private function emitLines(int $first, int $end, Scope $scope): void
    {
        for ($line = $first; $line < $end; ++$line) {
            $this->emitLine($line, $scope);
        }
    }

    private function emitLine(int $line, Scope $scope): void
    {
        $this->emitTo($this->lineStarts[$line] + $this->indentOf($line), Scope::Whitespace);
        $this->emitRestOfLine($line, $scope);
    }

    /**
     * Emit the rest of the line with one scope, then the line break.
     */
    private function emitRestOfLine(int $line, Scope $scope): void
    {
        $this->emitTo($this->trimmedLineEnd($line), $scope);
        $this->finishLine($line);
    }

    /**
     * Emit what remains of the line, trailing whitespace and line break included.
     */
    private function finishLine(int $line): void
    {
        $this->emitTo($this->trimmedLineEnd($line), Scope::MarkupText);
        $this->emitTo($line + 1 < $this->lineCount ? $this->lineStarts[$line + 1] : $this->length, Scope::Whitespace);
    }

    private function skipInlineWhitespace(int $line): void
    {
        $end = $this->lineEnds[$line];

        if ($this->cursor < $end) {
            $this->emitTo($this->cursor + strspn($this->code, " \t", $this->cursor, $end - $this->cursor), Scope::Whitespace);
        }
    }

    /**
     * Emit the text between the cursor and $offset with one scope.
     *
     * Consecutive whitespace is merged into a single token.
     */
    private function emitTo(int $offset, Scope $scope): void
    {
        if ($offset <= $this->cursor) {
            return;
        }

        if (Scope::Whitespace === $scope) {
            if ($this->whitespaceStart < 0) {
                $this->whitespaceStart = $this->cursor;
            }
        } else {
            $this->flushWhitespace();
            $this->tokens[] = new ParsedToken(substr($this->code, $this->cursor, $offset - $this->cursor), $scope);
        }

        $this->cursor = $offset;
    }

    private function flushWhitespace(): void
    {
        if ($this->whitespaceStart >= 0) {
            $this->tokens[] = new ParsedToken(substr($this->code, $this->whitespaceStart, $this->cursor - $this->whitespaceStart), Scope::Whitespace);
            $this->whitespaceStart = -1;
        }
    }

    /**
     * Return the length of an adornment line (one punctuation character
     * repeated), or 0 when the line is not one.
     */
    private function adornmentLength(string $text): int
    {
        return '' !== $text && !ctype_alnum($text[0]) && 1 === preg_match(self::ADORNMENT_PATTERN, $text)
            ? strlen(rtrim($text))
            : 0;
    }

    private function lineText(int $line): string
    {
        return substr($this->code, $this->lineStarts[$line], $this->lineEnds[$line] - $this->lineStarts[$line]);
    }

    private function isBlank(int $line): bool
    {
        $start = $this->lineStarts[$line];
        $length = $this->lineEnds[$line] - $start;

        return strspn($this->code, " \t", $start, $length) === $length;
    }

    private function indentOf(int $line): int
    {
        $start = $this->lineStarts[$line];

        return strspn($this->code, " \t", $start, $this->lineEnds[$line] - $start);
    }

    /**
     * Return the end of the line without trailing whitespace, never before the cursor.
     */
    private function trimmedLineEnd(int $line): int
    {
        $start = max($this->lineStarts[$line], $this->cursor);
        $end = $this->lineEnds[$line];

        while ($end > $start && (' ' === $this->code[$end - 1] || "\t" === $this->code[$end - 1])) {
            --$end;
        }

        return $end;
    }
}
