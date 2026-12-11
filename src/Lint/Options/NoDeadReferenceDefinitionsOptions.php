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
 * Options of the no-dead-reference-definitions rule.
 *
 * `ignoreComments` skips definitions whose destination is "#": the comment
 * idiom `[//]: # (comment)`, `[//]: # "comment"` or `[comment]: #`, which
 * renders nothing and is never meant to be used.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoDeadReferenceDefinitionsOptions implements LintRuleOptions
{
    public function __construct(
        public bool $ignoreComments = true,
    ) {}
}
