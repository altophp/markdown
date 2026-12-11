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

namespace Alto\Markdown\Lint\Options;

use Alto\Markdown\Lint\LintRuleOptions;

/**
 * Options of the blank-lines-around rule: the blocks that must be
 * separated from their neighbours by a blank line. `headings` follows
 * markdownlint MD022, `fences` MD031, `lists` MD032 and `tables` MD058.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class BlankLinesAroundOptions implements LintRuleOptions
{
    public function __construct(
        public bool $headings = true,
        public bool $lists = true,
        public bool $fences = true,
        public bool $tables = true,
    ) {}
}
