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

use Alto\Markdown\DocumentModel;
use Alto\Markdown\Lint\AfterTraversalRule;
use Alto\Markdown\Lint\BlockRule;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;

/**
 * Columns are counted from the start of the physical line, block quote
 * markers included. An item whose line holds a tab before the marker is
 * skipped: its column depends on the tab stop.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class ListIndentRule implements AfterTraversalRule, BlockRule
{
    /**
     * @var list<BlockEvent>
     */
    private array $events = [];

    public function id(): string
    {
        return 'list-indent';
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        $this->events[] = $event;

        return [];
    }

    public function afterTraversal(DocumentModel $model, RuleContext $context): iterable
    {
        $blocks = new BlockLines($model, $this->events);
        $this->events = [];
        $bytes = $model->source()->bytes;

        foreach (ListItems::byList($blocks) as $list => $items) {
            $first = null;

            foreach ($items as $item) {
                $marker = $this->marker($bytes, $blocks->events[$item]);

                if (null === $marker) {
                    continue;
                }

                if (null === $first) {
                    $first = $marker;
                    $problem = $this->nestedProblem($bytes, $blocks, $list, $marker, $context);

                    if (null !== $problem) {
                        yield $problem;
                    }

                    continue;
                }

                // Ordered markers of different widths may align on their delimiter.
                if ($marker[1] === $first[1] || ($marker[3] && $marker[2] === $first[2])) {
                    continue;
                }

                yield new LintProblem(
                    $this->id(),
                    \sprintf('List item marker must start at column %d, as the first item of the list.', $first[1] + 1),
                    new SourceRange($marker[0], $marker[0] + 1),
                    severity: $context->config->severityFor($this->id()),
                );
            }
        }
    }

    /**
     * A nested list starts at the content column of its parent item.
     *
     * @param array{int, int, int, bool} $marker
     */
    private function nestedProblem(string $bytes, BlockLines $blocks, int $list, array $marker, RuleContext $context): ?LintProblem
    {
        $parent = $blocks->parent($list);

        if (null === $parent || 'list-item' !== $blocks->events[$parent]->kind->name) {
            return null;
        }

        $content = $blocks->events[$parent]->range->startOffset;
        $parentMarker = $this->marker($bytes, $blocks->events[$parent]);
        $lineStart = self::lineStart($bytes, $content);

        if (null === $parentMarker || $parentMarker[0] < $lineStart || "\n" === ($bytes[$content] ?? "\n") || "\r" === $bytes[$content]) {
            return null;
        }

        $column = $content - $lineStart;

        if ($marker[1] === $column) {
            return null;
        }

        return new LintProblem(
            $this->id(),
            \sprintf('Nested list must start at column %d, the content column of its parent item.', $column + 1),
            new SourceRange($marker[0], $marker[0] + 1),
            severity: $context->config->severityFor($this->id()),
        );
    }

    /**
     * @return array{int, int, int, bool}|null marker offset, start and end columns (0-based), whether it is ordered
     */
    private function marker(string $bytes, BlockEvent $item): ?array
    {
        [$start, $end, $ordered] = ListMarker::range($bytes, $item->range->startOffset) ?? [0, 0, false];
        $lineStart = self::lineStart($bytes, $start);

        // No marker, or a tab or other text before it on the line.
        if ($end === $start || 1 !== preg_match('/^[ >]*$/', substr($bytes, $lineStart, $start - $lineStart))) {
            return null;
        }

        return [$start, $start - $lineStart, $end - 1 - $lineStart, $ordered];
    }

    private static function lineStart(string $bytes, int $offset): int
    {
        while ($offset > 0 && "\n" !== $bytes[$offset - 1] && "\r" !== $bytes[$offset - 1]) {
            --$offset;
        }

        return $offset;
    }
}
