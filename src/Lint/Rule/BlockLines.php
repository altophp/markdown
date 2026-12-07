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

namespace Alto\Markdown\Lint\Rule;

use Alto\Markdown\Document\ParsedDocumentModel;
use Alto\Markdown\DocumentModel;
use Alto\Markdown\Source\SourceLineIndex;
use Alto\Markdown\Traversal\BlockEvent;

/**
 * The physical lines of the blocks of one traversal, 1-based.
 *
 * A block range starts at its content, after list markers and block quote
 * prefixes, and a fenced code block range stops before its closing fence.
 * The last line of a block here includes the closing fence, and the last
 * line of a container includes the last line of its last descendant. It
 * is the last line with content: an HTML block that runs to the end of its
 * container can hold the blank lines after it.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class BlockLines
{
    /**
     * @var array<int, int>
     */
    private array $first = [];

    /**
     * @var array<int, int>
     */
    private array $last = [];

    /**
     * Last line of the range of each block, blank lines included.
     *
     * @var array<int, int>
     */
    private array $rangeLast = [];

    /**
     * @var array<int, int|null>
     */
    private array $parent = [];

    /**
     * @var array<int, int|null>
     */
    private array $previous = [];

    /**
     * @param list<BlockEvent> $events in traversal order
     */
    public function __construct(
        DocumentModel $model,
        public readonly array $events,
    ) {
        $lines = $model->source()->lineIndex();
        $stack = [];
        $lastChild = [];

        foreach ($events as $index => $event) {
            $this->first[$index] = $lines->line($event->range->startOffset);
            $this->rangeLast[$index] = $this->rangeLastLine($model, $lines, $event);
            $this->last[$index] = $this->contentLastLine($model, $lines, $event);

            while ([] !== $stack && $events[$stack[\count($stack) - 1]]->depth >= $event->depth) {
                $this->close($stack);
            }

            $parent = [] === $stack ? -1 : $stack[\count($stack) - 1];
            $this->parent[$index] = -1 === $parent ? null : $parent;
            $this->previous[$index] = $lastChild[$parent] ?? null;
            $lastChild[$parent] = $index;
            $stack[] = $index;
        }

        while ([] !== $stack) {
            $this->close($stack);
        }
    }

    public function firstLine(int $index): int
    {
        return $this->first[$index];
    }

    public function lastLine(int $index): int
    {
        return $this->last[$index];
    }

    /**
     * Index of the enclosing block event, null for the document.
     */
    public function parent(int $index): ?int
    {
        return $this->parent[$index];
    }

    /**
     * Index of the previous block with the same parent, if any.
     */
    public function previousSibling(int $index): ?int
    {
        return $this->previous[$index];
    }

    /**
     * Lines covered by the ranges of the blocks the filter accepts.
     *
     * @param \Closure(BlockEvent): bool $filter
     *
     * @return array<int, true>
     */
    public function linesOf(\Closure $filter): array
    {
        $covered = [];

        foreach ($this->events as $index => $event) {
            if (!$filter($event)) {
                continue;
            }

            for ($line = $this->first[$index]; $line <= $this->rangeLast[$index]; ++$line) {
                $covered[$line] = true;
            }
        }

        return $covered;
    }

    /**
     * @param list<int> $stack
     */
    private function close(array &$stack): void
    {
        $closed = array_pop($stack);

        if (null === $closed || [] === $stack) {
            return;
        }

        $parent = $stack[\count($stack) - 1];
        $this->last[$parent] = max($this->last[$parent], $this->last[$closed]);
    }

    private function rangeLastLine(DocumentModel $model, SourceLineIndex $lines, BlockEvent $event): int
    {
        $range = $event->range;

        if ($this->hasClosingFence($model, $event)) {
            return $lines->line($range->endOffset);
        }

        return $lines->line($range->endOffset > $range->startOffset ? $range->endOffset - 1 : $range->startOffset);
    }

    private function contentLastLine(DocumentModel $model, SourceLineIndex $lines, BlockEvent $event): int
    {
        $range = $event->range;

        if ($this->hasClosingFence($model, $event)) {
            return $lines->line($range->endOffset);
        }

        $bytes = $model->source()->bytes;
        $end = $range->endOffset;

        while ($end > $range->startOffset && str_contains(" \t\r\n", $bytes[$end - 1])) {
            --$end;
        }

        return $lines->line($end > $range->startOffset ? $end - 1 : $range->startOffset);
    }

    private function hasClosingFence(DocumentModel $model, BlockEvent $event): bool
    {
        return 'fenced-code' === $event->kind->name
            && $model instanceof ParsedDocumentModel
            && $event->range->endOffset < \strlen($model->source()->bytes)
            && $model->codeBlockFenceIsClosed($event->id->ordinal);
    }
}
