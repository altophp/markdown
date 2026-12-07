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
 * An inline rule that reads only some kinds of inline nodes: the engine
 * calls inline() for these kinds only. A rule without it sees every inline
 * node. An empty list still makes the engine parse inline content.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
interface InlineKindFilter extends InlineRule
{
    /**
     * @return list<string> inline kind names, such as "link"
     */
    public function inlineKinds(): array;
}
