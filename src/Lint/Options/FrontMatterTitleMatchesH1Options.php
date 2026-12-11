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
use Alto\Markdown\Extension\FrontMatter\FrontMatterDecoder;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Rule\FrontMatterTitle;

/**
 * Options of the front-matter-title-matches-h1 rule.
 *
 * `key` names the front matter key that holds the title (default
 * `title`). Its value is read by a line scan, or through `front-matter-decoder` when
 * one is set and the front matter decodes to a mapping.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class FrontMatterTitleMatchesH1Options implements LintRuleOptions
{
    /**
     * @param FrontMatterDecoder<mixed>|null $frontMatterDecoder
     *
     * @throws InvalidMarkdownArgumentException when the key has other characters than letters, digits, "_", "." and "-"
     */
    public function __construct(
        public string $key = 'title',
        public ?FrontMatterDecoder $frontMatterDecoder = null,
    ) {
        FrontMatterTitle::assertKey($key);
    }
}
