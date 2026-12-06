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
 * Line and column positions of a SourceRange.
 *
 * `end` is exclusive, like the range it comes from: it is the position just
 * after the last character. An empty range has `start == end`.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class SourceSpan
{
    public function __construct(
        public SourcePosition $start,
        public SourcePosition $end,
    ) {}
}
