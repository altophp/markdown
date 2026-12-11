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

namespace Alto\Markdown\Tests\Source;

use Alto\Markdown\Exception\SourcePositionException;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;
use Alto\Markdown\Source\LineEnding;
use Alto\Markdown\Source\SourceDocument;
use Alto\Markdown\Source\SourceLineIndex;
use Alto\Markdown\Source\SourcePosition;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Source\SourceSpan;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(SourceLineIndex::class)]
#[CoversClass(SourceDocument::class)]
#[CoversClass(SourcePosition::class)]
#[CoversClass(SourceSpan::class)]
final class SourceLineIndexTest extends TestCase
{
    /**
     * @param list<array{int, int, int}> $expected offset, line, column
     */
    #[DataProvider('provideLineEndings')]
    public function testLinesSplitOnEveryLineEnding(string $bytes, int $lineCount, array $expected): void
    {
        $index = new SourceLineIndex($bytes);

        self::assertSame($lineCount, $index->lineCount());

        foreach ($expected as [$offset, $line, $column]) {
            self::assertSame($line, $index->line($offset), 'line of offset ' . $offset);
            self::assertSame($column, $index->column($offset), 'column of offset ' . $offset);
        }
    }

    /**
     * @return iterable<string, array{string, int, list<array{int, int, int}>}>
     */
    public static function provideLineEndings(): iterable
    {
        yield 'empty' => ['', 1, [[0, 1, 1]]];
        yield 'single line' => ['abc', 1, [[0, 1, 1], [2, 1, 3], [3, 1, 4]]];
        yield 'lf' => ["ab\ncd", 2, [[2, 1, 3], [3, 2, 1], [4, 2, 2]]];
        yield 'crlf keeps the pair on its line' => ["ab\r\ncd", 2, [[2, 1, 3], [3, 1, 4], [4, 2, 1]]];
        yield 'lone cr' => ["ab\rcd", 2, [[2, 1, 3], [3, 2, 1]]];
        yield 'mixed' => ["a\nb\r\nc\rd", 4, [[0, 1, 1], [2, 2, 1], [5, 3, 1], [7, 4, 1]]];
        yield 'trailing newline opens an empty last line' => ["a\n", 2, [[1, 1, 2], [2, 2, 1]]];
        yield 'blank lines' => ["\n\n\n", 4, [[0, 1, 1], [1, 2, 1], [2, 3, 1], [3, 4, 1]]];
        yield 'cr then lf on separate pairs' => ["\r\r\n\n", 4, [[0, 1, 1], [1, 2, 1], [3, 3, 1], [4, 4, 1]]];
    }

    public function testColumnsCountCodePointsNotBytes(): void
    {
        $bytes = "# T\n\nÉtéé café https://x.y\n";
        $offset = strpos($bytes, 'https');
        self::assertIsInt($offset);

        $position = new SourceLineIndex($bytes)->position($offset);

        self::assertSame(3, $position->line);
        self::assertSame(11, $position->column);
        self::assertSame($offset, $position->offset);
    }

    public function testCombiningSequencesCountOneColumnPerCodePoint(): void
    {
        // "e" followed by U+0301: one grapheme, two code points.
        $bytes = "e\u{0301}x";

        self::assertSame(3, new SourceLineIndex($bytes)->column(3));
    }

    public function testUtf16ColumnsCountAstralCodePointsTwice(): void
    {
        $bytes = "a\u{1F600}b\u{E9}c";
        $index = new SourceLineIndex($bytes);
        $offset = strpos($bytes, 'c');
        self::assertIsInt($offset);

        self::assertSame(5, $index->column($offset));
        self::assertSame(6, $index->utf16Column($offset));
        self::assertSame(1, $index->utf16Column(0));
    }

    public function testBomIsNotAColumn(): void
    {
        $index = new SourceLineIndex("\xEF\xBB\xBFab\ncd");

        self::assertSame(1, $index->column(0));
        self::assertSame(1, $index->column(3));
        self::assertSame(2, $index->column(4));
        self::assertSame(1, $index->utf16Column(3));
        self::assertSame(2, $index->utf16Column(4));
        self::assertSame(2, $index->line(6));
        self::assertSame(1, $index->column(6));
    }

    public function testInvalidUtf8CountsEveryLeadByte(): void
    {
        $index = new SourceLineIndex("\xFF\xFEa");

        self::assertSame(3, $index->column(2));
    }

    public function testQueriesInAnyOrderAgree(): void
    {
        $bytes = "αβγ\nδεζ ηθι\n\nκλμ";
        $index = new SourceLineIndex($bytes);
        $expected = [];

        for ($offset = 0, $length = \strlen($bytes); $offset <= $length; ++$offset) {
            $expected[$offset] = [$index->line($offset), $index->column($offset)];
        }

        $fresh = new SourceLineIndex($bytes);

        foreach (array_reverse($expected, true) as $offset => [$line, $column]) {
            self::assertSame([$line, $column], [$fresh->line($offset), $fresh->column($offset)]);
        }

        self::assertSame([2, 4], $expected[strpos($bytes, ' ')]);
    }

    public function testLineStartOffsets(): void
    {
        $index = new SourceLineIndex("a\r\nbc\nd");

        self::assertSame(0, $index->lineStartOffset(1));
        self::assertSame(3, $index->lineStartOffset(2));
        self::assertSame(6, $index->lineStartOffset(3));
    }

    public function testLineStartOutOfRangeFails(): void
    {
        $this->expectException(SourcePositionException::class);
        $this->expectExceptionMessage('Line 3 is out of range [1, 2].');

        new SourceLineIndex("a\nb")->lineStartOffset(3);
    }

    public function testLineZeroFails(): void
    {
        $this->expectException(SourcePositionException::class);

        new SourceLineIndex('a')->lineStartOffset(0);
    }

    public function testOffsetOutOfRangeFails(): void
    {
        $this->expectException(SourcePositionException::class);
        $this->expectExceptionMessage('Offset 4 is out of range [0, 3].');

        new SourceLineIndex('abc')->position(4);
    }

    public function testNegativeOffsetFails(): void
    {
        $this->expectException(SourcePositionException::class);

        new SourceLineIndex('abc')->line(-1);
    }

    public function testReversedRangeFails(): void
    {
        $this->expectException(SourcePositionException::class);
        $this->expectExceptionMessage('Range 2..1 ends before it starts.');

        new SourceLineIndex('abc')->span(new SourceRange(2, 1));
    }

    public function testSpanEndIsExclusive(): void
    {
        $span = new SourceLineIndex("ab\ncdé\n")->span(new SourceRange(1, 7));

        self::assertSame([1, 2], [$span->start->line, $span->start->column]);
        self::assertSame([2, 4], [$span->end->line, $span->end->column]);
    }

    public function testSourceDocumentSharesOneIndex(): void
    {
        $source = new SourceDocument("# Title\n\nCafé ok\n", LineEnding::Lf, false);

        self::assertSame($source->lineIndex(), $source->lineIndex());
        self::assertEquals(new SourcePosition(3, 6, 15), $source->position(15));

        $span = $source->span(new SourceRange(9, 17));
        self::assertSame([3, 1], [$span->start->line, $span->start->column]);
        self::assertSame([3, 8], [$span->end->line, $span->end->column]);
    }

    public function testDocumentModelExposesPositionsOfLintProblems(): void
    {
        $document = Markdown::gfm()->fromString("# T\n\nÉtéé café https://x.y\n");
        $report = $document->lint(new LintConfig(['no-bare-urls']));

        self::assertCount(1, $report);
        $position = $document->model()->source()->position($report->problems[0]->range->startOffset);
        self::assertSame([3, 11], [$position->line, $position->column]);
    }

    /**
     * Thousands of problems in a large file: the previous CLI walked the
     * file from the start for every problem (90 s for 5 000 problems in
     * 733 KB). The budget is deliberately loose; a quadratic walk misses it by
     * two orders of magnitude, a logarithmic lookup meets it by as much.
     */
    public function testThousandsOfPositionsInALargeFileStayFast(): void
    {
        $line = "Été café, voir https://example.com/page et le reste de la ligne.\n";
        $bytes = str_repeat("## Section\n\n" . $line . "\n", 20_000);
        self::assertGreaterThan(1_500_000, \strlen($bytes));

        $offsets = [];
        $cursor = 0;

        while (false !== ($found = strpos($bytes, 'https', $cursor))) {
            $offsets[] = $found;
            $cursor = $found + 1;
        }

        self::assertCount(20_000, $offsets);

        $source = new SourceDocument($bytes, LineEnding::Lf, false);
        $start = hrtime(true);
        $last = null;

        foreach ($offsets as $offset) {
            $last = $source->position($offset);
        }

        $elapsedMs = (hrtime(true) - $start) / 1e6;

        self::assertInstanceOf(SourcePosition::class, $last);
        self::assertSame(80_000 - 1, $last->line);
        self::assertSame(16, $last->column);
        self::assertLessThan(2_000, $elapsedMs, \sprintf('20 000 positions took %.1f ms.', $elapsedMs));
    }
}
