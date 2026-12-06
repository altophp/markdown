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

/**
 * A human-facing position in a source document.
 *
 * `line` and `column` are 1-based. `column` counts Unicode code points from the
 * start of the line, not bytes and not grapheme clusters: "é" written as one
 * precomposed code point is one column, "é" written as "e" plus a combining
 * accent is two. Code points match what most editors, linters and terminals
 * report and need no Unicode segmentation tables. A UTF-8 BOM is not counted.
 * `offset` is the original byte offset the position was computed from.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class SourcePosition
{
    public function __construct(
        public int $line,
        public int $column,
        public int $offset,
    ) {}
}
