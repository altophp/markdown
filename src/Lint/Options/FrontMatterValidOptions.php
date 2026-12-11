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

/**
 * Options of the front-matter-valid rule.
 *
 * `front-matter-decoder` decodes the front matter (alto/frontmatter, or any YAML or TOML
 * library): an exception it throws, or a value that is not a mapping, is
 * reported. Without a decoder, the rule checks the top-level line structure
 * only: each top-level line must be a key, and strings and brackets must
 * be closed.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class FrontMatterValidOptions implements LintRuleOptions
{
    /**
     * @param FrontMatterDecoder<mixed>|null $frontMatterDecoder
     */
    public function __construct(
        public ?FrontMatterDecoder $frontMatterDecoder = null,
    ) {}
}
