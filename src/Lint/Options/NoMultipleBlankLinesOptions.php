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
 * Options of the no-multiple-blank-lines rule.
 *
 * `max` is the number of consecutive blank lines accepted, 1 by default as
 * in markdownlint MD012.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoMultipleBlankLinesOptions implements LintRuleOptions
{
    public function __construct(
        public int $max = 1,
    ) {
        if ($max < 1) {
            throw new InvalidMarkdownArgumentException(\sprintf('Maximum blank lines must be at least 1, %d given.', $max));
        }
    }
}
