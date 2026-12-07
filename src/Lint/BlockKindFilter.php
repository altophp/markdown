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

namespace Alto\Markdown\Lint;

/**
 * A block rule that reads only some kinds of blocks: the engine calls
 * enterBlock() for these kinds only. A rule without it sees every block.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
interface BlockKindFilter extends BlockRule
{
    /**
     * @return list<string> block kind names, such as "fenced-code"
     */
    public function blockKinds(): array;
}
