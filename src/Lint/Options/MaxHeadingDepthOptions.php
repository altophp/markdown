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

use Alto\Markdown\Exception\InvalidMarkdownArgumentException;
use Alto\Markdown\Lint\LintRuleOptions;

/**
 * Options of the max-heading-depth rule.
 *
 * `max` is the deepest heading level accepted, from 1 to 6.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class MaxHeadingDepthOptions implements LintRuleOptions
{
    public function __construct(
        public int $max = 4,
    ) {
        if ($max < 1 || $max > 6) {
            throw new InvalidMarkdownArgumentException(\sprintf('Maximum heading depth must be between 1 and 6, %d given.', $max));
        }
    }
}
