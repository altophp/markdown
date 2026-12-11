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

namespace Alto\Markdown\Formatter\Pass;

use Alto\Markdown\Document\ParsedDocumentModel;
use Alto\Markdown\DocumentModel;
use Alto\Markdown\Formatter\BlockEventCollector;
use Alto\Markdown\Formatter\FormatResult;
use Alto\Markdown\Formatter\FormattingLevel;
use Alto\Markdown\Formatter\FormattingPass;
use Alto\Markdown\Operation\SourcePatch;
use Alto\Markdown\Operation\SourcePatchOperation;
use Alto\Markdown\Parser\Block\GfmTableParser;
use Alto\Markdown\Render\MarkdownStyle;
use Alto\Markdown\Source\SourceRange;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class TableDelimiterFormattingPass implements FormattingPass
{
    public function level(): FormattingLevel
    {
        return FormattingLevel::Block;
    }

    public function format(DocumentModel $model, MarkdownStyle $style): FormatResult
    {
        if (!$style->normalizeTableDelimiters || !$model instanceof ParsedDocumentModel) {
            return new FormatResult();
        }

        $bytes = $model->source()->bytes;
        $operations = [];

        foreach (BlockEventCollector::collect($model) as $event) {
            if ('gfm:table' !== $event->kind->name || 1 !== $event->depth) {
                continue;
            }

            $payload = $model->blockPayload($event->id->ordinal);
            $separator = null === $payload ? false : strpos($payload, '|');
            $headerPair = false === $separator ? null : substr($payload, 0, $separator);

            if (null === $headerPair || 1 !== preg_match('/^(\\d+):(\\d+)$/D', $headerPair, $pair)) {
                continue;
            }

            $delimiterStart = $this->afterLineEnding($bytes, (int) $pair[2]);

            if (null === $delimiterStart) {
                continue;
            }

            $lineEnd = $this->lineEnd($bytes, $delimiterStart);
            $contentStart = $delimiterStart + strspn($bytes, ' ', $delimiterStart, min(3, $lineEnd - $delimiterStart));
            $rawLine = substr($bytes, $contentStart, $lineEnd - $contentStart);
            $line = rtrim($rawLine, " \t");
            $alignments = GfmTableParser::delimiterAlignments($line);

            if (null === $alignments) {
                continue;
            }

            if (MarkdownStyle::TABLE_ALIGNED === $style->tableStyle) {
                array_push($operations, ...$this->align($bytes, (int) $pair[1], $delimiterStart, $payload, $alignments));

                continue;
            }

            $trimmed = trim($line);
            $leadingPipe = str_starts_with($trimmed, '|');
            $trailingPipe = str_ends_with($trimmed, '|');
            $cells = array_map(
                static fn(string $alignment): string => match ($alignment) {
                    'left' => ':---',
                    'center' => ':---:',
                    'right' => '---:',
                    default => '---',
                },
                $alignments,
            );
            $replacement = ($leadingPipe ? '| ' : '') . implode(' | ', $cells) . ($trailingPipe ? ' |' : '');

            if ($line === $replacement) {
                continue;
            }

            // Trailing whitespace belongs to NoTrailingSpacesFormattingPass.
            // Keeping the ranges disjoint lets both source-level decisions
            // compose in one formatting operation.
            $range = new SourceRange($contentStart, $contentStart + \strlen($line));
            $operations[] = new SourcePatchOperation(new SourcePatch($range, $replacement, $range, 'format table delimiter row'));
        }

        return new FormatResult($operations);
    }

    /**
     * Rewrites every row of a table with outer pipes and cells padded to the
     * width of their column, following its alignment. A short row keeps its
     * cell count: the parsed document stays the same. A table with a row
     * longer than the header is left as is: GFM drops the extra cells, and
     * rewriting would drop them from the source too.
     *
     * @param list<'left'|'center'|'right'|''> $alignments
     *
     * @return list<SourcePatchOperation>
     */
    private function align(string $bytes, int $headerStart, int $delimiterStart, string $payload, array $alignments): array
    {
        $lines = [$this->lineStart($bytes, $headerStart), $delimiterStart];
        $rows = explode('|', $payload, 3)[2] ?? '';

        foreach ('' === $rows ? [] : explode(';', $rows) as $row) {
            $lines[] = $this->lineStart($bytes, (int) explode(':', $row, 2)[0]);
        }

        $columns = \count($alignments);
        $widths = array_map(static fn(string $alignment): int => 'center' === $alignment ? 5 : ('' === $alignment ? 3 : 4), $alignments);
        $cells = [];

        foreach ($lines as $index => $start) {
            $end = $this->lineEnd($bytes, $start);
            $text = rtrim(substr($bytes, $start, $end - $start), " \t");

            if (1 === $index) {
                $cells[$index] = ['start' => $start, 'text' => $text, 'cells' => []];

                continue;
            }

            $row = GfmTableParser::splitRow($text, raw: true);

            if (\count($row) > $columns) {
                return [];
            }

            foreach ($row as $column => $cell) {
                $widths[$column] = max($widths[$column], self::width($cell));
            }
            $cells[$index] = ['start' => $start, 'text' => $text, 'cells' => $row];
        }

        $operations = [];

        foreach ($cells as $index => $line) {
            $rendered = [];

            foreach ($alignments as $column => $alignment) {
                if (1 !== $index && !isset($line['cells'][$column])) {
                    break;
                }

                $rendered[] = 1 === $index
                    ? self::delimiter($alignment, $widths[$column])
                    : self::pad($line['cells'][$column], $alignment, $widths[$column]);
            }

            $replacement = '| ' . implode(' | ', $rendered) . ' |';

            if ($line['text'] === $replacement) {
                continue;
            }

            // Trailing whitespace stays with NoTrailingSpacesFormattingPass
            $range = new SourceRange($line['start'], $line['start'] + \strlen($line['text']));
            $operations[] = new SourcePatchOperation(new SourcePatch($range, $replacement, $range, 'format table row'));
        }

        return $operations;
    }

    private static function delimiter(string $alignment, int $width): string
    {
        return match ($alignment) {
            'left' => ':' . str_repeat('-', $width - 1),
            'center' => ':' . str_repeat('-', $width - 2) . ':',
            'right' => str_repeat('-', $width - 1) . ':',
            default => str_repeat('-', $width),
        };
    }

    private static function pad(string $cell, string $alignment, int $width): string
    {
        $missing = $width - self::width($cell);

        return match ($alignment) {
            'right' => str_repeat(' ', $missing) . $cell,
            'center' => str_repeat(' ', intdiv($missing, 2)) . $cell . str_repeat(' ', $missing - intdiv($missing, 2)),
            default => $cell . str_repeat(' ', $missing),
        };
    }

    /**
     * Display width in a monospace font: one column per code point, two for
     * East Asian wide characters, none for combining marks. Computed without
     * mbstring, so every environment pads the same way.
     */
    private static function width(string $text): int
    {
        if (1 !== preg_match('//u', $text)) {
            return \strlen($text);
        }

        $codePoints = (int) preg_match_all('/./su', $text);
        $marks = (int) preg_match_all('/[\p{Mn}\p{Me}\x{200B}-\x{200D}\x{FE0F}]/u', $text);
        $wide = (int) preg_match_all('/[\x{1100}-\x{115F}\x{2E80}-\x{303E}\x{3041}-\x{33FF}\x{3400}-\x{4DBF}\x{4E00}-\x{9FFF}\x{A000}-\x{A4CF}\x{AC00}-\x{D7A3}\x{F900}-\x{FAFF}\x{FE30}-\x{FE4F}\x{FF00}-\x{FF60}\x{FFE0}-\x{FFE6}\x{1F300}-\x{1F64F}\x{1F900}-\x{1F9FF}\x{20000}-\x{3FFFD}]/u', $text);

        return $codePoints - $marks + $wide;
    }

    private function lineStart(string $bytes, int $offset): int
    {
        while ($offset > 0 && "\n" !== $bytes[$offset - 1] && "\r" !== $bytes[$offset - 1]) {
            --$offset;
        }

        return $offset;
    }

    private function afterLineEnding(string $bytes, int $offset): ?int
    {
        if ($offset >= \strlen($bytes)) {
            return null;
        }

        if ("\r" === $bytes[$offset] && "\n" === ($bytes[$offset + 1] ?? null)) {
            return $offset + 2;
        }

        return "\r" === $bytes[$offset] || "\n" === $bytes[$offset] ? $offset + 1 : null;
    }

    private function lineEnd(string $bytes, int $offset): int
    {
        return \min($offset + strcspn($bytes, "\r\n", $offset), \strlen($bytes));
    }
}
