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
use Alto\Markdown\Extension\Gfm\GfmExtension;
use Alto\Markdown\Lint\BlockKindFilter;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Operation\SourcePatch;
use Alto\Markdown\Operation\SourcePatchOperation;
use Alto\Markdown\Parser\Block\GfmTableParser;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;

/**
 * GFM renders a short row with empty cells and drops the cells of a long
 * one. The fix appends the empty cells to a short row, which keeps the
 * rendered table; a long row is reported without a fix, since removing its
 * extra cells would delete text.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class ConsistentTableColumnsRule implements BlockKindFilter
{
    public function id(): string
    {
        return 'consistent-table-columns';
    }

    public function blockKinds(): array
    {
        return [GfmExtension::TABLE_KIND];
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        if (GfmExtension::TABLE_KIND !== $event->kind->name || !$event->model instanceof ParsedDocumentModel) {
            return;
        }

        [$header] = $event->model->tableParts($event->id->ordinal);
        $expected = \count($header);

        foreach ($event->model->tableBodyRows($event->id->ordinal) as [$cells, $range]) {
            $actual = \count($cells);

            if ($actual === $expected) {
                continue;
            }

            yield new LintProblem(
                $this->id(),
                \sprintf('Table row has %d columns; expected %d.', $actual, $expected),
                $range,
                $actual < $expected ? $this->fix($event->model->source()->bytes, $range, $expected - $actual, $expected) : null,
                severity: $context->config->severityFor($this->id()),
            );
        }
    }

    /**
     * Appends $missing empty cells after the last one. A row without a
     * closing pipe needs one more: a final pipe closes the row instead of
     * opening a cell.
     */
    private function fix(string $bytes, SourceRange $range, int $missing, int $expected): ?SourcePatchOperation
    {
        $row = substr($bytes, $range->startOffset, $range->endOffset - $range->startOffset);
        $content = rtrim($row, " \t\r\n");
        $closed = str_ends_with($content, '|') && 0 === (\strlen($content) - 1 - \strlen(rtrim(substr($content, 0, -1), '\\'))) % 2;
        $cells = str_repeat(' |', $missing + ($closed ? 0 : 1));

        // A pipe inside a code span or an escape the split reads otherwise:
        // no fix rather than a row that renders differently.
        if (\count(GfmTableParser::splitRow($content . $cells)) !== $expected) {
            return null;
        }

        $offset = $range->startOffset + \strlen($content);
        $insertion = new SourceRange($offset, $offset);

        return new SourcePatchOperation(new SourcePatch($insertion, $cells, $insertion, 'add missing table cells'));
    }
}
