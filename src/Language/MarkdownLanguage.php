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
use Alto\Code\Highlight\Parser\StreamBuilder;
use Alto\Code\Highlight\Scope;

/**
 * Markdown language parser.
 *
 * Supports CommonMark and GitHub Flavored Markdown.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class MarkdownLanguage implements LanguageInterface, EmbeddedLanguageCapable
{
    /**
     * Characters that may open an inline construct.
     */
    private const string INLINE_OPENERS = '\\`*_~![<';

    private const string LIST_ITEM = '/^([ \t]*)([-*+]|\d{1,9}[.)])(?:([ \t]+)(.*))?$/';

    /**
     * Delimiter runs with no closing run left in the text being parsed inline,
     * keyed by character and length, so that a line of unmatched openers stays linear.
     *
     * @var array<string, true>
     */
    private array $unmatchedRuns = [];

    public function getIdentifier(): string
    {
        return 'markdown';
    }

    public function parse(string $code): ParsedStream
    {
        return $this->parseWithEmbedding($code, EmbeddedLanguageContext::disabled());
    }

    public function parseWithEmbedding(string $code, EmbeddedLanguageContext $context): ParsedStream
    {
        $stream = new StreamBuilder();
        $lines = explode("\n", $code);
        $count = count($lines);
        $previousBlank = true;
        $inList = false;
        $inIndentedCode = false;

        for ($i = 0; $i < $count; ++$i) {
            $line = $lines[$i];

            if ($i > 0) {
                $stream->add("\n", Scope::Whitespace);
            }

            if ('' === trim($line)) {
                $this->emit($stream, $line, Scope::Whitespace);
                $previousBlank = true;

                continue;
            }

            $afterBlank = $previousBlank;
            $previousBlank = false;

            // Indented code block: four spaces or a tab after a blank line, outside a list.
            if (1 === preg_match('/^(?: {4}|\t)/', $line) && ($inIndentedCode || ($afterBlank && !$inList))) {
                $inIndentedCode = true;
                $indent = strspn($line, " \t");
                $stream->add(substr($line, 0, $indent), Scope::Whitespace);
                $stream->add(substr($line, $indent), Scope::String);

                continue;
            }
            $inIndentedCode = false;

            if (1 === preg_match(self::LIST_ITEM, $line)) {
                $inList = true;
            } elseif (1 !== preg_match('/^[ \t]/', $line)) {
                $inList = false;
            }

            if (1 === preg_match('/^([ \t]*)(`{3,}|~{3,})(.*)$/', $line, $matches)
                && !('`' === $matches[2][0] && str_contains($matches[3], '`'))) {
                $i = $this->addFencedCode($lines, $i, $matches, $stream, $context);

                continue;
            }

            if ($this->addAtxHeading($line, $stream)
                || $this->addThematicBreak($line, $stream)
                || $this->addBlockquote($line, $stream)
                || $this->addDefinition($line, $stream)
                || $this->addListItem($line, $stream, Scope::MarkupText)) {
                continue;
            }

            if (str_contains($line, '|')) {
                $this->addTableRow($line, $stream);

                continue;
            }

            // Setext heading: a paragraph line underlined with "=" or "-".
            if ($i + 1 < $count && 1 === preg_match('/^( {0,3})(=+|-+)([ \t]*)$/', $lines[$i + 1], $underline)) {
                $this->parseInline($line, $stream, Scope::SectionName);
                $stream->add("\n", Scope::Whitespace);
                $this->emit($stream, $underline[1], Scope::Whitespace);
                $stream->add($underline[2], Scope::SectionName);
                $this->emit($stream, $underline[3], Scope::Whitespace);
                ++$i;

                continue;
            }

            $this->parseInline($line, $stream, Scope::MarkupText);
        }

        return $stream->build();
    }

    /**
     * Adds a fenced code block and returns the index of its last line.
     *
     * @param list<string>        $lines
     * @param array<int, string> $opening indentation, fence and info string of the opening line
     */
    private function addFencedCode(array $lines, int $start, array $opening, StreamBuilder $stream, EmbeddedLanguageContext $context): int
    {
        [, $indent, $fence, $info] = $opening;
        $this->emit($stream, $indent, Scope::Whitespace);
        $stream->add($fence, Scope::Punctuation);
        $this->addPadded($info, Scope::AttributeValue, $stream);

        $lang = explode(' ', trim(strtr($info, "\t", ' ')))[0];
        $closing = '/^([ \t]*)(' . preg_quote($fence[0], '/') . '{' . strlen($fence) . ',})([ \t]*)$/';
        $count = count($lines);
        $end = $start + 1;

        while ($end < $count && 1 !== preg_match($closing, $lines[$end])) {
            ++$end;
        }

        // An unclosed block runs to the end of the document.
        if ($end > $start + 1) {
            $stream->add("\n", Scope::Whitespace);
            $content = implode("\n", array_slice($lines, $start + 1, $end - $start - 1));
            if ('' !== $lang && '' !== $content && $context->supportsEmbedding()) {
                $stream->appendStream($context->parseEmbedded($lang, $content));
            } else {
                $this->emit($stream, $content, Scope::String);
            }
        }

        if ($end >= $count || 1 !== preg_match($closing, $lines[$end], $matches)) {
            return $count;
        }

        $stream->add("\n", Scope::Whitespace);
        $this->emit($stream, $matches[1], Scope::Whitespace);
        $stream->add($matches[2], Scope::Punctuation);
        $this->emit($stream, $matches[3], Scope::Whitespace);

        return $end;
    }

    private function addAtxHeading(string $line, StreamBuilder $stream): bool
    {
        if (1 !== preg_match('/^( {0,3})(#{1,6})(?:([ \t]+)(.*))?$/', $line, $matches)) {
            return false;
        }

        $this->emit($stream, $matches[1], Scope::Whitespace);
        $stream->add($matches[2], Scope::SectionName);
        $this->emit($stream, $matches[3] ?? '', Scope::Whitespace);
        $this->parseInline($matches[4] ?? '', $stream, Scope::SectionName);

        return true;
    }

    private function addThematicBreak(string $line, StreamBuilder $stream): bool
    {
        if (1 !== preg_match('/^( {0,3})(([-*_])(?:[ \t]*\3){2,})([ \t]*)$/', $line, $matches)) {
            return false;
        }

        $this->emit($stream, $matches[1], Scope::Whitespace);
        $stream->add($matches[2], Scope::Punctuation);
        $this->emit($stream, $matches[4], Scope::Whitespace);

        return true;
    }

    /**
     * Quoted text takes the scope of the quote marker; list markers and inline
     * constructs inside the quote keep their own scopes.
     */
    private function addBlockquote(string $line, StreamBuilder $stream): bool
    {
        if (1 !== preg_match('/^([ \t]*)((?:>[ \t]?)+)(.*)$/', $line, $matches)) {
            return false;
        }

        $this->emit($stream, $matches[1], Scope::Whitespace);
        $stream->add($matches[2], Scope::TagName);
        if (!$this->addListItem($matches[3], $stream, Scope::TagName)) {
            $this->parseInline($matches[3], $stream, Scope::TagName);
        }

        return true;
    }

    /**
     * Link reference definitions ("[label]: url") and footnote definitions ("[^label]: text").
     */
    private function addDefinition(string $line, StreamBuilder $stream): bool
    {
        if (1 === preg_match('/^( {0,3})\[\^([^\]\s]+)\]:(.*)$/', $line, $matches)) {
            $this->emit($stream, $matches[1], Scope::Whitespace);
            $stream->add('[', Scope::Punctuation);
            $stream->add('^', Scope::Punctuation);
            $stream->add($matches[2], Scope::AttributeName);
            $stream->add(']:', Scope::Punctuation);
            $this->parseInline($matches[3], $stream, Scope::MarkupText);

            return true;
        }

        $pattern = '/^( {0,3})\[((?:[^\]\\\\]|\\\\.)+)\]:([ \t]*)(<[^>]*>|\S+)(?:([ \t]+)("[^"]*"|\'[^\']*\'|\([^)]*\)))?([ \t]*)$/';
        if (1 !== preg_match($pattern, $line, $matches)) {
            return false;
        }

        $this->emit($stream, $matches[1], Scope::Whitespace);
        $stream->add('[', Scope::Punctuation);
        $stream->add($matches[2], Scope::AttributeName);
        $stream->add(']:', Scope::Punctuation);
        $this->emit($stream, $matches[3], Scope::Whitespace);
        $stream->add($matches[4], Scope::AttributeValue);
        $this->emit($stream, $matches[5], Scope::Whitespace);
        $this->emit($stream, $matches[6], Scope::String);
        $this->emit($stream, $matches[7], Scope::Whitespace);

        return true;
    }

    private function addListItem(string $line, StreamBuilder $stream, Scope $textScope): bool
    {
        if (1 !== preg_match(self::LIST_ITEM, $line, $matches)) {
            return false;
        }

        $this->emit($stream, $matches[1], Scope::Whitespace);
        $marker = $matches[2];
        if (ctype_digit($marker[0])) {
            $stream->add(substr($marker, 0, -1), Scope::Number);
            $stream->add(substr($marker, -1), Scope::Punctuation);
        } else {
            // Bullets keep the marker scope of quotes and RST lists, as Pygments does (keyword).
            $stream->add($marker, Scope::TagName);
        }
        $this->emit($stream, $matches[3] ?? '', Scope::Whitespace);

        $content = $matches[4] ?? '';
        if (1 === preg_match('/^(\[[ xX]\])([ \t]+|$)(.*)$/', $content, $task)) {
            $stream->add($task[1], Scope::Keyword);
            $this->emit($stream, $task[2], Scope::Whitespace);
            $content = $task[3];
        }
        $this->parseInline($content, $stream, $textScope);

        return true;
    }

    private function addTableRow(string $line, StreamBuilder $stream): void
    {
        $cells = preg_split('/(?<!\\\\)\|/', $line) ?: [$line];
        $delimiterRow = 1 === preg_match('/^[ \t]*\|?(?:[ \t]*:?-+:?[ \t]*\|)*[ \t]*:?-+:?[ \t]*\|?[ \t]*$/', $line);

        foreach ($cells as $i => $cell) {
            if ($i > 0) {
                $stream->add('|', Scope::Punctuation);
            }
            if ($delimiterRow) {
                $this->addPadded($cell, Scope::Punctuation, $stream);
            } else {
                $this->parseInline($cell, $stream, Scope::MarkupText);
            }
        }
    }

    /**
     * Parse inline formatting: emphasis, code spans, links, autolinks, HTML and escapes.
     *
     * Plain text takes $textScope; emphasized text takes Scope::Keyword.
     */
    private function parseInline(string $text, StreamBuilder $stream, Scope $textScope): void
    {
        $position = 0;
        $length = strlen($text);
        $plain = '';
        $outerUnmatchedRuns = $this->unmatchedRuns;
        $this->unmatchedRuns = [];

        while ($position < $length) {
            $run = strcspn($text, self::INLINE_OPENERS, $position);
            if ($run > 0) {
                $plain .= substr($text, $position, $run);
                $position += $run;

                continue;
            }

            $next = match ($text[$position]) {
                '\\' => $this->matchEscape($text, $position, $stream, $textScope, $plain),
                '`' => $this->matchCodeSpan($text, $position, $stream, $textScope, $plain),
                '*', '_', '~' => $this->matchEmphasis($text, $position, $stream, $textScope, $plain),
                '<' => $this->matchAngle($text, $position, $stream, $textScope, $plain),
                default => $this->matchLink($text, $position, $stream, $textScope, $plain),
            };

            if (null === $next) {
                $plain .= $text[$position];
                $next = $position + 1;
            }
            $position = $next;
        }

        $this->flush($stream, $plain, $textScope);
        $this->unmatchedRuns = $outerUnmatchedRuns;
    }

    private function matchEscape(string $text, int $position, StreamBuilder $stream, Scope $textScope, string &$plain): ?int
    {
        $escaped = substr($text, $position + 1, 1);
        if (1 !== preg_match('/^[!-\/:-@\[-`{-~]$/', $escaped)) {
            return null;
        }

        $this->flush($stream, $plain, $textScope);
        $stream->add('\\' . $escaped, Scope::String);

        return $position + 2;
    }

    private function matchCodeSpan(string $text, int $position, StreamBuilder $stream, Scope $textScope, string &$plain): int
    {
        $run = strspn($text, '`', $position);
        $close = $this->findRun($text, '`', $run, $position + $run, false);

        if (null === $close) {
            $plain .= substr($text, $position, $run);

            return $position + $run;
        }

        $this->flush($stream, $plain, $textScope);
        $stream->add(substr($text, $position, $run), Scope::Punctuation);
        $this->emit($stream, substr($text, $position + $run, $close - $position - $run), Scope::String);
        $stream->add(substr($text, $close, $run), Scope::Punctuation);

        return $close + $run;
    }

    /**
     * Emphasis ("*" or "_", up to three) and strikethrough ("~~"). The delimiters
     * are punctuation and the text between them is a keyword.
     */
    private function matchEmphasis(string $text, int $position, StreamBuilder $stream, Scope $textScope, string &$plain): int
    {
        $char = $text[$position];
        $run = strspn($text, $char, $position);
        $after = substr($text, $position + $run, 1);
        $intraword = '_' === $char && $position > 0 && ctype_alnum($text[$position - 1]);
        $close = null;

        if (('~' === $char ? 2 === $run : $run <= 3) && '' !== $after && !ctype_space($after) && !$intraword) {
            $close = $this->findRun($text, $char, $run, $position + $run, true);
        }

        if (null === $close) {
            $plain .= substr($text, $position, $run);

            return $position + $run;
        }

        $this->flush($stream, $plain, $textScope);
        $delimiter = substr($text, $position, $run);
        $stream->add($delimiter, Scope::Punctuation);
        $this->parseInline(substr($text, $position + $run, $close - $position - $run), $stream, Scope::Keyword);
        $stream->add($delimiter, Scope::Punctuation);

        return $close + $run;
    }

    /**
     * Finds a run of exactly $length $char from $offset. A closing emphasis run
     * must follow a non-space character and, for "_", not precede a word character.
     */
    private function findRun(string $text, string $char, int $length, int $offset, bool $closing): ?int
    {
        $key = $char . $length;
        if (isset($this->unmatchedRuns[$key])) {
            return null;
        }

        while (false !== ($found = strpos($text, $char, $offset))) {
            $run = strspn($text, $char, $found);
            $valid = $run === $length;
            if ($valid && $closing) {
                $valid = !ctype_space($text[$found - 1])
                    && ('_' !== $char || !ctype_alnum(substr($text, $found + $run, 1)));
            }
            if ($valid) {
                return $found;
            }
            $offset = $found + $run;
        }

        // Openers further right only search a suffix of this range.
        $this->unmatchedRuns[$key] = true;

        return null;
    }

    /**
     * Inline links, reference links, shortcut references, images and footnote references.
     */
    private function matchLink(string $text, int $position, StreamBuilder $stream, Scope $textScope, string &$plain): ?int
    {
        $open = '!' === $text[$position] ? '![' : '[';
        if ('![' === $open && '[' !== substr($text, $position + 1, 1)) {
            return null;
        }
        $start = $position + strlen($open);

        if ('[' === $open && 1 === preg_match('/\G\^([^\]\s]+)\]/', $text, $footnote, 0, $start)) {
            $this->flush($stream, $plain, $textScope);
            $stream->add('[', Scope::Punctuation);
            $stream->add('^', Scope::Punctuation);
            $stream->add($footnote[1], Scope::AttributeName);
            $stream->add(']', Scope::Punctuation);

            return $start + strlen($footnote[0]);
        }

        if (1 !== preg_match('/\G((?:[^\[\]\\\\]|\\\\.)*)\]/', $text, $label, 0, $start)) {
            return null;
        }
        $after = $start + strlen($label[0]);

        $destination = '/\G\(([ \t]*)(<[^>]*>|[^\s()]*)(?:([ \t]+)("[^"]*"|\'[^\']*\'|\([^)]*\)))?([ \t]*)\)/';
        if (1 === preg_match($destination, $text, $link, 0, $after)) {
            $this->flush($stream, $plain, $textScope);
            $stream->add($open, Scope::Punctuation);
            $this->parseInline($label[1], $stream, $textScope);
            $stream->add('](', Scope::Punctuation);
            $this->emit($stream, $link[1], Scope::Whitespace);
            $this->emit($stream, $link[2], Scope::AttributeValue);
            $this->emit($stream, $link[3], Scope::Whitespace);
            $this->emit($stream, $link[4], Scope::String);
            $this->emit($stream, $link[5], Scope::Whitespace);
            $stream->add(')', Scope::Punctuation);

            return $after + strlen($link[0]);
        }

        $hasReference = 1 === preg_match('/\G\[([^\[\]]*)\]/', $text, $reference, 0, $after);
        if (!$hasReference && '' === $label[1]) {
            return null;
        }

        $this->flush($stream, $plain, $textScope);
        $stream->add($open, Scope::Punctuation);
        $this->parseInline($label[1], $stream, $textScope);
        if (!$hasReference) {
            $stream->add(']', Scope::Punctuation);

            return $after;
        }

        $stream->add('][', Scope::Punctuation);
        $this->emit($stream, $reference[1], Scope::AttributeName);
        $stream->add(']', Scope::Punctuation);

        return $after + strlen($reference[0]);
    }

    /**
     * HTML comments, autolinks ("<https://...>", "<user@host>") and inline HTML tags.
     */
    private function matchAngle(string $text, int $position, StreamBuilder $stream, Scope $textScope, string &$plain): ?int
    {
        if (1 === preg_match('/\G<!--.*?-->/', $text, $matches, 0, $position)) {
            $this->flush($stream, $plain, $textScope);
            $stream->add($matches[0], Scope::Comment);

            return $position + strlen($matches[0]);
        }

        $autolink = '/\G<([A-Za-z][A-Za-z0-9+.\-]{1,31}:[^\s<>]*|[A-Za-z0-9.!#$%&\'*+\/=?^_`{|}~\-]+@[A-Za-z0-9](?:[A-Za-z0-9\-]*[A-Za-z0-9])?(?:\.[A-Za-z0-9](?:[A-Za-z0-9\-]*[A-Za-z0-9])?)*)>/';
        if (1 === preg_match($autolink, $text, $matches, 0, $position)) {
            $this->flush($stream, $plain, $textScope);
            $stream->add('<', Scope::Punctuation);
            $stream->add($matches[1], Scope::AttributeValue);
            $stream->add('>', Scope::Punctuation);

            return $position + strlen($matches[0]);
        }

        $tag = '/\G(<\/?)([A-Za-z][A-Za-z0-9\-]*)((?:\s+[A-Za-z_:][A-Za-z0-9_.:\-]*(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+))?)*)(\s*)(\/?>)/';
        if (1 !== preg_match($tag, $text, $matches, 0, $position)) {
            return null;
        }

        $this->flush($stream, $plain, $textScope);
        $stream->add($matches[1], Scope::TagName);
        $stream->add($matches[2], Scope::TagName);
        $this->addTagAttributes($matches[3], $stream);
        $this->emit($stream, $matches[4], Scope::Whitespace);
        $stream->add($matches[5], Scope::TagName);

        return $position + strlen($matches[0]);
    }

    /**
     * Attributes of an inline HTML tag, scoped as HtmlLanguage scopes them.
     */
    private function addTagAttributes(string $attributes, StreamBuilder $stream): void
    {
        preg_match_all('/(\s+)([^\s=]+)(?:(\s*)(=)(\s*)("[^"]*"|\'[^\']*\'|\S+))?/', $attributes, $matches, \PREG_SET_ORDER);
        foreach ($matches as $attribute) {
            $stream->add($attribute[1], Scope::Whitespace);
            $stream->add($attribute[2], Scope::TagAttributeName);
            $this->emit($stream, $attribute[3] ?? '', Scope::Whitespace);
            $this->emit($stream, $attribute[4] ?? '', Scope::Punctuation);
            $this->emit($stream, $attribute[5] ?? '', Scope::Whitespace);
            $this->emit($stream, $attribute[6] ?? '', Scope::TagAttributeValue);
        }
    }

    /**
     * Adds $text with its leading and trailing blanks as separate whitespace tokens.
     */
    private function addPadded(string $text, Scope $scope, StreamBuilder $stream): void
    {
        $trimmed = trim($text, " \t");
        $leading = strspn($text, " \t");
        $this->emit($stream, substr($text, 0, $leading), Scope::Whitespace);
        $this->emit($stream, $trimmed, $scope);
        if ('' !== $trimmed) {
            $this->emit($stream, substr($text, $leading + strlen($trimmed)), Scope::Whitespace);
        }
    }

    private function flush(StreamBuilder $stream, string &$plain, Scope $scope): void
    {
        $this->emit($stream, $plain, $scope);
        $plain = '';
    }

    private function emit(StreamBuilder $stream, string $text, Scope $scope): void
    {
        if ('' !== $text) {
            $stream->add($text, $scope);
        }
    }
}
