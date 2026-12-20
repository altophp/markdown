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

namespace Alto\Markdown\Formatter;

use Alto\Markdown\DocumentModel;
use Alto\Markdown\Operation\SourcePatch;
use Alto\Markdown\Operation\SourcePatchOperation;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * Lays out the lines of paragraphs: drops leading whitespace that Markdown
 * ignores, and, with a width, rewraps the text.
 *
 * Only paragraphs are touched, at the top level or inside block quotes and
 * lists. Code, HTML, tables, headings and every inline construct that cannot
 * contain a line break (code spans, inline HTML, images, autolinks, link
 * destinations) are left as written. A paragraph this class cannot lay out
 * with certainty is skipped whole.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class ParagraphLayout
{
    private const array CONTAINERS = ['document', 'block-quote', 'list', 'list-item'];

    private const array TRANSPARENT_INLINES = ['text', 'emphasis', 'strong', 'strikethrough', 'soft-break', 'hard-break', 'link'];

    /**
     * A word that, at the start of a line, would open another block: a list
     * marker, a heading, a thematic break, a setext underline, a quote, a
     * fence, a table row, or an HTML block that may interrupt a paragraph
     * (a comment, an instruction, a declaration, or a block-level tag).
     */
    private const string UNSAFE_LINE_START = '/^(?:[-+*=]|[-*_=:|]{2,}|#{1,6}|\d{1,9}[.)]|>.*|`{3,}.*|~{3,}.*|\|.*|\$\$.*|<(?:[!?].*|\/?(?:script|pre|style|textarea|address|article|aside|base|basefont|blockquote|body|caption|center|col|colgroup|dd|details|dialog|dir|div|dl|dt|fieldset|figcaption|figure|footer|form|frame|frameset|h[1-6]|head|header|hr|html|iframe|legend|li|link|main|menu|menuitem|nav|noframes|ol|optgroup|option|p|param|search|section|summary|table|tbody|td|tfoot|th|thead|title|tr|track|ul)(?:[\s>\/].*)?))$/i';

    /**
     * @param int  $width          0 only drops leading whitespace; otherwise the line width to wrap at
     * @param bool $absorbTrailing whether a space before a joined line break is replaced with it
     *                             (true when no other pass removes trailing spaces)
     */
    public function __construct(
        private int $width = 0,
        private bool $absorbTrailing = false,
    ) {}

    public const string INDENT = 'indent';

    public const string WRAP = 'wrap';

    /**
     * @param list<BlockEvent>  $events
     * @param list<InlineEvent> $inlineEvents
     *
     * @return list<SourcePatchOperation>
     */
    public function operations(DocumentModel $model, array $events, array $inlineEvents, string $description): array
    {
        return array_map(
            static fn(array $finding): SourcePatchOperation => new SourcePatchOperation(new SourcePatch($finding[0], $finding[1], $finding[0], $description)),
            $this->findings($model, $events, $inlineEvents),
        );
    }

    /**
     * Each change, with what it fixes: self::INDENT or self::WRAP.
     *
     * @param list<BlockEvent>  $events
     * @param list<InlineEvent> $inlineEvents
     *
     * @return list<array{SourceRange, string, string}>
     */
    public function findings(DocumentModel $model, array $events, array $inlineEvents): array
    {
        $bytes = $model->source()->bytes;
        $inlineEvents = $this->sorted($inlineEvents);
        $findings = [];
        $stack = [];

        foreach ($events as $event) {
            $stack = \array_slice($stack, 0, $event->depth);
            $stack[$event->depth] = $event;

            if ('paragraph' !== $event->kind->name) {
                continue;
            }

            array_push($findings, ...$this->paragraph($bytes, $event, \array_slice($stack, 0, $event->depth), $this->inlinesWithin($inlineEvents, $event->range)));
        }

        return $findings;
    }

    /**
     * Whether a word at the start of a line would be read as something else
     * than text.
     */
    public static function opensABlock(string $word): bool
    {
        return 1 === preg_match(self::UNSAFE_LINE_START, $word);
    }

    /**
     * The width of a text in code points.
     */
    public static function width(string $text): int
    {
        if ('' === $text) {
            return 0;
        }

        $count = preg_match_all('/./su', $text);

        return false === $count ? \strlen($text) : $count;
    }

    /**
     * @param list<BlockEvent>  $ancestors
     * @param list<InlineEvent> $inlines
     *
     * @return list<array{SourceRange, string, string}>
     */
    private function paragraph(string $bytes, BlockEvent $paragraph, array $ancestors, array $inlines): array
    {
        foreach ($ancestors as $ancestor) {
            if (!\in_array($ancestor->kind->name, self::CONTAINERS, true)) {
                return [];
            }
        }

        $container = null;
        foreach ($ancestors as $ancestor) {
            if (\in_array($ancestor->kind->name, ['block-quote', 'list-item'], true)) {
                $container = $ancestor;
            }
        }

        $prefix = $this->continuationPrefix($bytes, $container);

        if (null === $prefix) {
            return [];
        }

        $parts = $this->parts($bytes, $paragraph->range, $inlines, $this->width > 0);

        if (null === $parts) {
            return [];
        }

        $patches = [];
        $firstLine = $this->lineStart($bytes, $paragraph->range->startOffset);
        $firstPrefix = substr($bytes, $firstLine, $paragraph->range->startOffset - $firstLine);
        $firstWidth = self::width($firstPrefix);

        // The first line carries its own prefix only when the paragraph does
        // not open its container (a second paragraph in an item or a quote).
        if (null !== $container && 'block-quote' === $container->kind->name && $this->lineStart($bytes, $container->range->startOffset) === $firstLine) {
            // "> text" with more than the one space after the marker.
            $gap = substr($bytes, $container->range->startOffset, $paragraph->range->startOffset - $container->range->startOffset);

            if ('' !== $gap && '' === trim($gap, ' ')) {
                $patches[] = [new SourceRange($container->range->startOffset, $paragraph->range->startOffset), '', self::INDENT];
                $firstWidth -= \strlen($gap);
            }
        } elseif (null === $container || $this->lineStart($bytes, $container->range->startOffset) !== $firstLine) {
            $replacement = $this->excessIndent($firstPrefix, $prefix);

            if (null !== $replacement) {
                $patches[] = [new SourceRange($firstLine, $paragraph->range->startOffset), $replacement, self::INDENT];
                $firstWidth = self::width($replacement);
            }
        }

        if ($this->width > 0) {
            // "[foo]: /url "title" ok" is text; broken before "ok", its first
            // line would become a definition.
            if (1 === preg_match('/\G\[[^\]\r\n]*\]:/', $bytes, $unused, 0, $paragraph->range->startOffset)) {
                return $patches;
            }

            return array_merge($patches, $this->wrap($bytes, $parts, $prefix, $firstWidth));
        }

        foreach ($parts['gaps'] as $index => [$kind, $start, $end]) {
            if ('space' === $kind) {
                continue;
            }

            $patch = $this->trimBreak($bytes, $start, $end, $prefix, $this->wordAt($bytes, $parts['words'][$index + 1]));

            if (null !== $patch) {
                $patches[] = $patch;
            }
        }

        return $patches;
    }

    /**
     * The text a continuation line starts with inside the container: its
     * quote markers kept, its list markers turned into spaces.
     */
    private function continuationPrefix(string $bytes, ?BlockEvent $container): ?string
    {
        if (null === $container) {
            return '';
        }

        $start = $container->range->startOffset;
        $text = substr($bytes, $this->lineStart($bytes, $start), $start - $this->lineStart($bytes, $start));

        // A quote marker may be followed by no space; its continuation lines get one.
        if ('block-quote' === $container->kind->name && str_ends_with($text, '>')) {
            $text .= ' ';
        }

        if (1 !== preg_match('~^(?:[ \t>]|[-+*]|\d{1,9}[.)])+$~', $text) || !str_ends_with($text, ' ')) {
            return null;
        }

        return (string) preg_replace_callback(
            '~[-+*]|\d{1,9}[.)]~',
            static fn(array $marker): string => str_repeat(' ', \strlen($marker[0])),
            $text,
        );
    }

    /**
     * The prefix to write instead of $actual, when $actual only has more
     * whitespace than $expected.
     */
    private function excessIndent(string $actual, string $expected): ?string
    {
        if ($actual === $expected
            || str_contains($actual, "\t")
            || str_contains($expected, "\t")
            || \strlen($actual) <= \strlen($expected)
            || str_replace(' ', '', $actual) !== str_replace(' ', '', $expected)
        ) {
            return null;
        }

        return $expected;
    }

    /**
     * @return array{SourceRange, string, string}|null
     */
    private function trimBreak(string $bytes, int $start, int $end, string $prefix, string $nextWord): ?array
    {
        // Without its indentation, the next word could open a block: "Foo" then "    ***".
        if (self::opensABlock($nextWord)) {
            return null;
        }

        $eol = $this->eolLength($bytes, $start);
        $actual = substr($bytes, $start + $eol, $end - $start - $eol);
        $replacement = $this->excessIndent($actual, $prefix);

        return null === $replacement ? null : [new SourceRange($start + $eol, $end), $replacement, self::INDENT];
    }

    /**
     * Splits the paragraph into words and the gaps between them.
     *
     * @param list<InlineEvent> $inlines
     * @param bool              $wholeLines whether a construct that spans lines (a code span) makes the paragraph unfit
     *
     * @return array{words: list<array{int, int}>, gaps: list<array{string, int, int, int}>}|null
     *                                                                                          gaps[i] is the gap before word i + 1: its kind, start, end, and where the whitespace before it starts
     */
    private function parts(string $bytes, SourceRange $range, array $inlines, bool $wholeLines): ?array
    {
        $soft = [];
        $hard = [];
        $opaque = [];

        foreach ($inlines as $inline) {
            $start = $inline->range->startOffset;
            $end = $inline->range->endOffset;

            switch ($inline->kind) {
                case 'soft-break':
                    $soft[$start] = $end;
                    break;
                case 'hard-break':
                    $hard[$start] = $end;
                    break;
                case 'link':
                    $opaque[] = [$this->linkTail($inlines, $inline), $end];
                    break;
                default:
                    if (!\in_array($inline->kind, self::TRANSPARENT_INLINES, true)) {
                        $opaque[] = [$start, $end];
                    }
            }
        }

        $opaqueEnd = $this->opaqueEnds($opaque);
        $length = $range->endOffset;
        $words = [];
        $gaps = [];
        $wordStart = null;
        $trail = null;
        $i = $range->startOffset;

        while ($i < $length) {
            if (isset($soft[$i]) || isset($hard[$i])) {
                $this->closeWord($words, $wordStart, null !== $trail ? $trail : $i);
                $gaps[] = isset($soft[$i])
                    ? ['soft', $i, $soft[$i], $trail ?? $i]
                    : ['hard', $i, $hard[$i], $trail ?? $i];
                $i = $soft[$i] ?? $hard[$i];
                $trail = null;

                continue;
            }

            if (isset($opaqueEnd[$i])) {
                $wordStart ??= $i;
                $trail = null;
                $end = $opaqueEnd[$i];

                if ($wholeLines && $this->hasLineEnding($bytes, $i, $end)) {
                    return null;
                }

                $i = $end;

                continue;
            }

            $byte = $bytes[$i];

            if (' ' === $byte || "\t" === $byte) {
                $run = $i;

                while ($run < $length && (' ' === $bytes[$run] || "\t" === $bytes[$run]) && !isset($soft[$run]) && !isset($hard[$run]) && !isset($opaqueEnd[$run])) {
                    ++$run;
                }

                if ($run >= $length || isset($soft[$run]) || isset($hard[$run])) {
                    $trail = $i;
                    $i = $run;

                    continue;
                }

                $this->closeWord($words, $wordStart, $i);
                $gaps[] = ['space', $i, $run, $i];
                $i = $run;
                $trail = null;

                continue;
            }

            $wordStart ??= $i;
            $trail = null;
            ++$i;
        }

        $this->closeWord($words, $wordStart, null !== $trail ? $trail : $length);

        return ['words' => $words, 'gaps' => $gaps];
    }

    /**
     * @param list<array{int, int}> $words
     *
     * @param-out null $start
     */
    private function closeWord(array &$words, ?int &$start, int $end): void
    {
        if (null !== $start && $end > $start) {
            $words[] = [$start, $end];
        }

        $start = null;
    }

    /**
     * Where the part of a link that is not its text starts: the closing
     * bracket and the destination or reference.
     *
     * @param list<InlineEvent> $inlines
     */
    private function linkTail(array $inlines, InlineEvent $link): int
    {
        $tail = $link->range->startOffset;

        foreach ($inlines as $inline) {
            if ($inline !== $link
                && $inline->range->startOffset >= $link->range->startOffset
                && $inline->range->endOffset <= $link->range->endOffset
            ) {
                $tail = max($tail, $inline->range->endOffset);
            }
        }

        return $tail;
    }

    /**
     * @param list<array{int, int}> $ranges
     *
     * @return array<int, int> the end of the opaque range that starts at each offset
     */
    private function opaqueEnds(array $ranges): array
    {
        usort($ranges, static fn(array $a, array $b): int => $a[0] <=> $b[0]);
        $ends = [];
        $start = null;
        $end = 0;

        foreach ($ranges as [$next, $nextEnd]) {
            if (null !== $start && $next <= $end) {
                $end = max($end, $nextEnd);

                continue;
            }

            if (null !== $start) {
                $ends[$start] = $end;
            }

            $start = $next;
            $end = $nextEnd;
        }

        if (null !== $start) {
            $ends[$start] = $end;
        }

        return $ends;
    }

    private function hasLineEnding(string $bytes, int $start, int $end): bool
    {
        return strcspn($bytes, "\r\n", $start, $end - $start) < $end - $start;
    }

    /**
     * @param array{words: list<array{int, int}>, gaps: list<array{string, int, int, int}>} $parts
     *
     * @return list<array{SourceRange, string, string}>
     */
    private function wrap(string $bytes, array $parts, string $prefix, int $firstWidth): array
    {
        $words = $parts['words'];
        $gaps = $parts['gaps'];
        $patches = [];
        $eol = $this->dominantEol($bytes, $gaps);
        $widthOf = static fn(int $i): int => self::width(substr($bytes, $words[$i][0], $words[$i][1] - $words[$i][0]));
        $prefixWidth = self::width($prefix);

        // 'join' keeps a word on the line, 'break' starts a new one.
        $decision = [];
        $lineStart = 0;
        $current = $firstWidth + $widthOf(0);

        for ($i = 1, $count = \count($words); $i < $count; ++$i) {
            [$kind, $start, $end] = $gaps[$i - 1];

            if ('hard' === $kind) {
                $decision[$i] = 'hard';
                $lineStart = $i;
                $actual = substr($bytes, $start + $this->eolLength($bytes, $start), $end - $start - $this->eolLength($bytes, $start));
                $trimmed = self::opensABlock($this->wordAt($bytes, $words[$i])) ? null : $this->excessIndent($actual, $prefix);
                $current = self::width($trimmed ?? $actual) + $widthOf($i);

                continue;
            }

            $gapWidth = 'soft' === $kind ? 1 : self::width(substr($bytes, $start, $end - $start));
            $word = $widthOf($i);

            if ($current + $gapWidth + $word <= $this->width) {
                $decision[$i] = 'join';
                $current += $gapWidth + $word;

                continue;
            }

            $text = substr($bytes, $words[$i][0], $words[$i][1] - $words[$i][0]);

            if (self::opensABlock($text)) {
                $previous = $i - 1;
                $previousText = substr($bytes, $words[$previous][0], $words[$previous][1] - $words[$previous][0]);

                if ($previous > $lineStart && !self::opensABlock($previousText) && 'hard' !== ($decision[$previous] ?? null)) {
                    $decision[$previous] = 'break';
                    $decision[$i] = 'join';
                    $lineStart = $previous;
                    $current = $prefixWidth + $widthOf($previous) + $gapWidth + $word;

                    continue;
                }

                $decision[$i] = 'join';
                $current += $gapWidth + $word;

                continue;
            }

            $decision[$i] = 'break';
            $lineStart = $i;
            $current = $prefixWidth + $word;
        }

        foreach ($gaps as $index => [$kind, $start, $end, $before]) {
            $choice = $decision[$index + 1] ?? 'join';

            if ('hard' === $kind) {
                $patch = $this->trimBreak($bytes, $start, $end, $prefix, $this->wordAt($bytes, $words[$index + 1]));

                if (null !== $patch) {
                    $patches[] = $patch;
                }

                continue;
            }

            $lineEnding = 'soft' === $kind ? substr($bytes, $start, $this->eolLength($bytes, $start)) : $eol;
            $replacement = 'break' === $choice ? $lineEnding . $prefix : ' ';

            if ('space' === $kind) {
                if ('break' === $choice) {
                    $patches[] = [new SourceRange($start, $end), $replacement, self::WRAP];
                }

                continue;
            }

            $from = $this->absorbTrailing && 'join' === $choice ? $before : $start;

            if (substr($bytes, $from, $end - $from) !== $replacement) {
                $patches[] = [new SourceRange($from, $end), $replacement, self::WRAP];
            }
        }

        return $patches;
    }

    /**
     * @param list<array{string, int, int, int}> $gaps
     */
    private function dominantEol(string $bytes, array $gaps): string
    {
        foreach ($gaps as [$kind, $start]) {
            if ('space' !== $kind) {
                return substr($bytes, $start, $this->eolLength($bytes, $start));
            }
        }

        if (1 === preg_match('/\r\n|\n|\r/', $bytes, $match)) {
            return $match[0];
        }

        return "\n";
    }

    /**
     * @param array{int, int} $word
     */
    private function wordAt(string $bytes, array $word): string
    {
        return substr($bytes, $word[0], $word[1] - $word[0]);
    }

    private function eolLength(string $bytes, int $offset): int
    {
        return "\r" === ($bytes[$offset] ?? '') && "\n" === ($bytes[$offset + 1] ?? '') ? 2 : 1;
    }

    private function lineStart(string $bytes, int $offset): int
    {
        while ($offset > 0 && "\n" !== $bytes[$offset - 1] && "\r" !== $bytes[$offset - 1]) {
            --$offset;
        }

        return $offset;
    }

    /**
     * @param list<InlineEvent> $events
     *
     * @return list<InlineEvent>
     */
    private function sorted(array $events): array
    {
        usort($events, static fn(InlineEvent $a, InlineEvent $b): int => [$a->range->startOffset, -$a->range->endOffset] <=> [$b->range->startOffset, -$b->range->endOffset]);

        return $events;
    }

    /**
     * @param list<InlineEvent> $sorted
     *
     * @return list<InlineEvent>
     */
    private function inlinesWithin(array $sorted, SourceRange $range): array
    {
        $low = 0;
        $high = \count($sorted);

        while ($low < $high) {
            $middle = intdiv($low + $high, 2);

            if ($sorted[$middle]->range->startOffset < $range->startOffset) {
                $low = $middle + 1;
            } else {
                $high = $middle;
            }
        }

        $within = [];

        for ($i = $low, $count = \count($sorted); $i < $count && $sorted[$i]->range->startOffset < $range->endOffset; ++$i) {
            if ($sorted[$i]->range->endOffset <= $range->endOffset) {
                $within[] = $sorted[$i];
            }
        }

        return $within;
    }
}
