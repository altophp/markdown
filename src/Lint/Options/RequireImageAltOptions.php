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
 * Options of the require-image-alt rule.
 *
 * `html` also checks the `<img>` elements of inline HTML and HTML
 * blocks: each needs a non-empty `alt` attribute, unless it is hidden
 * from assistive technologies with `aria-hidden="true"`.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class RequireImageAltOptions implements LintRuleOptions
{
    public function __construct(
        public bool $html = true,
    ) {}
}
