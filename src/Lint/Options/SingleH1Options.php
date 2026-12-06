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

use Alto\Markdown\Extension\FrontMatter\FrontMatterDecoder;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Rule\FrontMatterTitle;

/**
 * Options of the single-h1 rule.
 *
 * `frontMatterTitle` names the front matter key that counts as the level 1
 * heading, as in RequireTitleOptions: when the front matter sets it to a
 * non-empty value, every level 1 heading of the body is a second title.
 * Null counts headings only. `frontMatterDecoder` reads the decoded mapping
 * instead of the line scan.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class SingleH1Options implements LintRuleOptions
{
    /**
     * @param FrontMatterDecoder<mixed>|null $frontMatterDecoder
     */
    public function __construct(
        public ?string $frontMatterTitle = 'title',
        public ?FrontMatterDecoder $frontMatterDecoder = null,
    ) {
        FrontMatterTitle::assertKey($frontMatterTitle);
    }
}
