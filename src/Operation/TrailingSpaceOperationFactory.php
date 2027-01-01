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

        // Runs and leaf events arrive in source order. Skip containers (which
        // overlap their children) and keep each cursor on the next possible match.
        $block = 0;
        $inline = 0;
        foreach ($runs[0] as [$run, $start]) {
            $range = new SourceRange($start, $start + \strlen($run));

            while (isset($events[$block])) {
                $candidate = $events[$block];
                if ($candidate->range->endOffset >= $range->endOffset && \in_array($candidate->kind->name, [
                    'paragraph', 'setext-heading', 'indented-code', 'fenced-code', 'html-block', 'frontmatter:block',
                ], true)) {
                    break;
                }
                ++$block;
            }

            while (isset($inlineEvents[$inline])) {
                $span = $inlineEvents[$inline];
                if ($span->range->endOffset >= $range->endOffset && \in_array($span->kind, ['code-span', 'html-inline'], true)) {
                    break;
                }
                ++$inline;
            }

            $event = $events[$block] ?? null;
            if (null !== $event && $event->range->startOffset > $start) {
                $event = null;
            }

            if (!$this->isOpaquePayload($bytes, $start, $event, $inlineEvents[$inline] ?? null)) {
                $hardBreak = $this->isParagraphHardBreak($bytes, $range, $event);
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

    private function isOpaquePayload(string $bytes, int $start, ?BlockEvent $event, ?InlineEvent $inline): bool
    {
        if (null !== $inline && $inline->range->startOffset <= $start) {
            return true;
        }

        if (null === $event) {
            return false;
        }

        return match ($event->kind->name) {
            'indented-code', 'html-block', 'frontmatter:block' => true,
            'fenced-code' => $start > $this->lineEnd($bytes, $event->range->startOffset),
            default => false,
        };
    }

    private function isParagraphHardBreak(string $bytes, SourceRange $range, ?BlockEvent $event): bool
    {
        if (null === $event || !\in_array($event->kind->name, ['paragraph', 'setext-heading'], true)) {
            return false;
        }

        $length = $range->endOffset - $range->startOffset;
        if ($length < 2 || strspn($bytes, ' ', $range->startOffset, $length) !== $length) {
            return false;
        }

        // A hard break needs another content line in this block. A setext
        // underline does not count as one.
        $contentEnd = 'setext-heading' === $event->kind->name
            ? $this->lastLineStart($bytes, $event->range)
            : $event->range->endOffset;

        return $this->nextLineStart($bytes, $range->endOffset) < $contentEnd;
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
