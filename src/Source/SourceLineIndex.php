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

namespace Alto\Markdown\Source;

use Alto\Markdown\Exception\SourcePositionException;

/**
 * Maps byte offsets to 1-based lines and columns.
 *
 * The line-start table is built once, on the first query, in one pass over the
 * bytes. A line ends at "\n", "\r\n" or a lone "\r"; the line ending belongs
 * to the line it ends. A trailing line ending opens a last, empty line.
 *
 * A line lookup is a binary search over the table: O(log n) in the number of
 * lines. A column counts the code points between the line start and the
 * offset, so it costs the length of that line prefix. Ascending queries on the
 * same line (the order of a sorted lint report) resume from the previous
 * answer, so a report with many problems on one long line stays linear.
 *
 * Columns count Unicode code points ({@see SourcePosition}); utf16Column()
 * counts UTF-16 code units for protocols that require them (LSP). Invalid
 * UTF-8 never fails: every byte that is not a continuation byte counts as one
 * code point. A UTF-8 BOM at offset 0 is not counted.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class SourceLineIndex
{
    private const string BOM = "\xEF\xBB\xBF";

    /**
     * Byte offset of each line start, 0-based by line.
     *
     * @var list<int>|null
     */
    private ?array $starts = null;

    private readonly int $length;

    private readonly int $bomLength;

    private int $cursorLine = -1;

    private int $cursorOffset = 0;

    private int $cursorColumn = 0;

    public function __construct(private readonly string $bytes)
    {
        $this->length = \strlen($bytes);
        $this->bomLength = str_starts_with($bytes, self::BOM) ? \strlen(self::BOM) : 0;
    }

    public function lineCount(): int
    {
        return \count($this->starts());
    }

    /**
     * Byte offset where the given 1-based line starts.
     */
    public function lineStartOffset(int $line): int
    {
        $starts = $this->starts();

        if ($line < 1 || $line > \count($starts)) {
            throw new SourcePositionException(\sprintf('Line %d is out of range [1, %d].', $line, \count($starts)));
        }

        return $starts[$line - 1];
    }

    /**
     * 1-based line holding the byte offset.
     */
    public function line(int $offset): int
    {
        $this->assertOffset($offset);

        return $this->lineIndexOf($offset) + 1;
    }

    /**
     * 1-based column of the byte offset, in Unicode code points.
     */
    public function column(int $offset): int
    {
        $this->assertOffset($offset);

        return $this->codePointColumn($this->lineIndexOf($offset), $offset);
    }

    /**
     * 1-based column of the byte offset, in UTF-16 code units.
     *
     * Equal to column() except that each code point outside the Basic
     * Multilingual Plane (four UTF-8 bytes) counts twice.
     */
    public function utf16Column(int $offset): int
    {
        $this->assertOffset($offset);
        $lineIndex = $this->lineIndexOf($offset);
        $start = max($this->starts()[$lineIndex], 0 === $lineIndex ? $this->bomLength : 0);

        if ($offset <= $start) {
            return 1;
        }

        $prefix = substr($this->bytes, $start, $offset - $start);

        return $this->codePointColumn($lineIndex, $offset) + self::countBytes('/[\xF0-\xF7]/', $prefix);
    }

    public function position(int $offset): SourcePosition
    {
        $this->assertOffset($offset);
        $lineIndex = $this->lineIndexOf($offset);

        return new SourcePosition($lineIndex + 1, $this->codePointColumn($lineIndex, $offset), $offset);
    }

    public function span(SourceRange $range): SourceSpan
    {
        if ($range->endOffset < $range->startOffset) {
            throw new SourcePositionException(\sprintf('Range %d..%d ends before it starts.', $range->startOffset, $range->endOffset));
        }

        return new SourceSpan($this->position($range->startOffset), $this->position($range->endOffset));
    }

    /**
     * @return list<int>
     */
    private function starts(): array
    {
        if (null !== $this->starts) {
            return $this->starts;
        }

        $bytes = $this->bytes;
        $length = $this->length;
        $starts = [0];
        $offset = strcspn($bytes, "\r\n");

        while ($offset < $length) {
            $offset += "\r" === $bytes[$offset] && $offset + 1 < $length && "\n" === $bytes[$offset + 1] ? 2 : 1;
            $starts[] = $offset;
            $offset += strcspn($bytes, "\r\n", $offset);
        }

        return $this->starts = $starts;
    }

    private function lineIndexOf(int $offset): int
    {
        $starts = $this->starts();

        if (
            $this->cursorLine >= 0
            && $offset >= $starts[$this->cursorLine]
            && (!isset($starts[$this->cursorLine + 1]) || $offset < $starts[$this->cursorLine + 1])
        ) {
            return $this->cursorLine;
        }

        $low = 0;
        $high = \count($starts) - 1;

        while ($low < $high) {
            $middle = ($low + $high + 1) >> 1;

            if ($starts[$middle] <= $offset) {
                $low = $middle;
            } else {
                $high = $middle - 1;
            }
        }

        return $low;
    }

    private function codePointColumn(int $lineIndex, int $offset): int
    {
        $start = max($this->starts()[$lineIndex], 0 === $lineIndex ? $this->bomLength : 0);

        if ($offset <= $start) {
            return 1;
        }

        $from = $start;
        $column = 1;

        if ($lineIndex === $this->cursorLine && $offset >= $this->cursorOffset) {
            $from = $this->cursorOffset;
            $column = $this->cursorColumn;
        }

        if ($offset > $from) {
            $prefix = substr($this->bytes, $from, $offset - $from);
            $column += \strlen($prefix) - self::countBytes('/[\x80-\xBF]/', $prefix);
        }

        $this->cursorLine = $lineIndex;
        $this->cursorOffset = $offset;
        $this->cursorColumn = $column;

        return $column;
    }

    /**
     * Number of bytes matching a single-byte class. The patterns carry no
     * "u" modifier, so they never fail on invalid UTF-8.
     */
    private static function countBytes(string $pattern, string $bytes): int
    {
        $count = preg_match_all($pattern, $bytes);

        return false === $count ? 0 : $count;
    }

    private function assertOffset(int $offset): void
    {
        if ($offset < 0 || $offset > $this->length) {
            throw new SourcePositionException(\sprintf('Offset %d is out of range [0, %d].', $offset, $this->length));
        }
    }
}
