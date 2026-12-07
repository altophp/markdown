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
 * Options of the heading-punctuation rule.
 *
 * `punctuation` lists the characters a heading must not end with. The
 * default, ".,;:!", is the one of markdownlint MD026 without its full-width
 * forms: a question mark is accepted, since a heading can ask the question
 * the section answers.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class HeadingPunctuationOptions implements LintRuleOptions
{
    public function __construct(
        public string $punctuation = '.,;:!',
    ) {}
}
