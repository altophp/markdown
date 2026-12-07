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
 * Options of the no-emphasis-as-heading rule.
 *
 * `punctuation` lists the characters that make an emphasized line a
 * sentence rather than a heading: a line ending with one is not reported,
 * as in markdownlint MD036.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoEmphasisAsHeadingOptions implements LintRuleOptions
{
    public function __construct(
        public string $punctuation = '.,;:!?',
    ) {}
}
