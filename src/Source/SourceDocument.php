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
 * The source bytes of a document, with line and column lookups.
 *
 * Offsets are original byte offsets, BOM included. The line index is built on
 * the first position query and shared by every later one.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class SourceDocument
{
    private SourceLineIndex $lineIndex;

    public function __construct(
        public string $bytes,
        public LineEnding $dominantEol,
        public bool $hasBom,
    ) {
        $this->lineIndex = new SourceLineIndex($bytes);
    }

    public function lineIndex(): SourceLineIndex
    {
        return $this->lineIndex;
    }

    /**
     * 1-based line and code point column of a byte offset.
     *
     * @throws SourcePositionException when the offset is outside [0, length]
     */
    public function position(int $offset): SourcePosition
    {
        return $this->lineIndex->position($offset);
    }

    /**
     * Start and exclusive end positions of a byte range.
     *
     * @throws SourcePositionException when the range is outside the source
     */
    public function span(SourceRange $range): SourceSpan
    {
        return $this->lineIndex->span($range);
    }
}
