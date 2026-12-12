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

namespace Alto\Markdown\Operation;

use Alto\Markdown\DocumentModel;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class TrailingSpaceOperationFactory
{
    /**
     * @param list<BlockEvent>  $events
     * @param list<InlineEvent> $inlineEvents
     *
     * @return list<SourcePatchOperation>
     */
    public function create(
        DocumentModel $model,
        array $events,
        array $inlineEvents,
        string $description,
    ): array {
        return array_map(
            static fn(array $finding): SourcePatchOperation => $finding[0],
            $this->findings($model, $events, $inlineEvents, $description),
        );
    }

    /**
     * Each operation, with whether the whitespace is a paragraph hard break.
     *
     * A hard break keeps exactly $hardBreakSpaces spaces. With 0, it becomes
     * a backslash hard break, which renders the same.
     *
     * @param list<BlockEvent>  $events
     * @param list<InlineEvent> $inlineEvents
     *
     * @return list<array{SourcePatchOperation, bool}>
     */
    public function findings(
        DocumentModel $model,
        array $events,
        array $inlineEvents,
        string $description,
        int $hardBreakSpaces = 2,
    ): array {
        $bytes = $model->source()->bytes;
        $findings = [];

        // Every run of spaces and tabs before a line ending, in one scan: most
        // lines have none, so the loop below only sees the few that do. The
        // lookbehind starts a match at the run start only (linear time).
        preg_match_all('/(?<![ \t])[ \t]++(?=[\r\n]|\z)/', $bytes, $runs, \PREG_OFFSET_CAPTURE);

        foreach ($runs[0] as [$run, $start]) {
            $range = new SourceRange($start, $start + \strlen($run));

            if (!$this->isOpaquePayload($bytes, $range, $events, $inlineEvents)) {
                $hardBreak = $this->isParagraphHardBreak($bytes, $range, $events);
                $replacement = match (true) {
                    !$hardBreak => '',
                    $hardBreakSpaces > 0 => str_repeat(' ', $hardBreakSpaces),
                    default => $this->backslashBreak($bytes, $range->startOffset),
                };

                if ($replacement !== $run) {
                    $findings[] = [new SourcePatchOperation(new SourcePatch($range, $replacement, $range, $description)), $hardBreak];
                }
            }
        }

        return $findings;
    }

    /**
     * A backslash hard break. A backslash right before the spaces is a
     * literal one (a space follows it); written before the new backslash it
     * would escape it, so it is escaped first.
     */
    private function backslashBreak(string $bytes, int $offset): string
    {
        $backslashes = 0;

        while ($offset - $backslashes > 0 && '\\' === $bytes[$offset - $backslashes - 1]) {
            ++$backslashes;
        }

        return 1 === $backslashes % 2 ? '\\\\' : '\\';
    }

    private function lineEnd(string $bytes, int $lineStart): int
    {
        return \min($lineStart + strcspn($bytes, "\r\n", $lineStart), \strlen($bytes));
    }

    private function nextLineStart(string $bytes, int $lineEnd): int
    {
        $length = \strlen($bytes);

        if ($lineEnd < $length && "\r" === $bytes[$lineEnd]) {
            ++$lineEnd;
        }

        if ($lineEnd < $length && "\n" === $bytes[$lineEnd]) {
            ++$lineEnd;
        }

        return $lineEnd;
    }

    /**
     * @param list<BlockEvent>  $events
     * @param list<InlineEvent> $inlineEvents
     */
    private function isOpaquePayload(string $bytes, SourceRange $range, array $events, array $inlineEvents): bool
    {
        foreach ($events as $event) {
            if (\in_array($event->kind->name, ['indented-code', 'html-block', 'frontmatter:block'], true)
                && $event->range->startOffset <= $range->startOffset
                && $range->endOffset <= $event->range->endOffset
            ) {
                return true;
            }

            if ('fenced-code' !== $event->kind->name) {
                continue;
            }

            $payloadStart = $this->nextLineStart($bytes, $this->lineEnd($bytes, $event->range->startOffset));

            if ($payloadStart <= $range->startOffset && $range->endOffset <= $event->range->endOffset) {
                return true;
            }
        }

        foreach ($inlineEvents as $event) {
            if (\in_array($event->kind, ['code-span', 'html-inline'], true)
                && $event->range->startOffset <= $range->startOffset
                && $range->endOffset <= $event->range->endOffset
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the whitespace is two or more spaces ending a paragraph or
     * setext heading line that another line of the same block follows.
     *
     * @param list<BlockEvent> $events
     */
    private function isParagraphHardBreak(string $bytes, SourceRange $range, array $events): bool
    {
        $length = $range->endOffset - $range->startOffset;

        if ($length < 2 || str_repeat(' ', $length) !== substr($bytes, $range->startOffset, $length)) {
            return false;
        }

        // A hard break needs a following line in the same paragraph: on the
        // last line, CommonMark drops the spaces and renders no break.
        $nextLineStart = $this->nextLineStart($bytes, $range->endOffset);

        foreach ($events as $event) {
            $kind = $event->kind->name;

            if (('paragraph' === $kind || 'setext-heading' === $kind)
                && $event->range->startOffset <= $range->startOffset
                && $range->endOffset <= $event->range->endOffset
            ) {
                // A setext heading ends with its underline, which is not content.
                $contentEnd = 'setext-heading' === $kind
                    ? $this->lastLineStart($bytes, $event->range)
                    : $event->range->endOffset;

                return $nextLineStart < $contentEnd;
            }
        }

        return false;
    }

    private function lastLineStart(string $bytes, SourceRange $range): int
    {
        $offset = $range->endOffset;

        while ($offset > $range->startOffset && str_contains("\r\n", $bytes[$offset - 1])) {
            --$offset;
        }

        while ($offset > $range->startOffset && !str_contains("\r\n", $bytes[$offset - 1])) {
            --$offset;
        }

        return $offset;
    }
}
