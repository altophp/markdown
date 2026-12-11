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
 * Options of the max-line-length rule.
 *
 * `max` is the longest line accepted, in Unicode code points. `headings`,
 * `codeBlocks` and `tables` choose whether the lines of these blocks are
 * checked. With `ignoreUrls`, a line whose overflow holds no whitespace
 * and ends in a URL, an autolink or a link destination is accepted: the
 * line cannot be broken there. `ignorePattern` is a PCRE pattern, with
 * its delimiters; a line it matches is accepted.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class MaxLineLengthOptions implements LintRuleOptions
{
    public function __construct(
        public int $max = 80,
        public bool $headings = true,
        public bool $codeBlocks = false,
        public bool $tables = false,
        public bool $ignoreUrls = true,
        public ?string $ignorePattern = null,
    ) {
        if ($max < 1) {
            throw new InvalidMarkdownArgumentException(\sprintf('Maximum line length must be at least 1, %d given.', $max));
        }

        if (null !== $ignorePattern && false === @preg_match($ignorePattern, '')) {
            throw new InvalidMarkdownArgumentException(\sprintf('Ignore pattern "%s" is not a valid regular expression.', $ignorePattern));
        }
    }
}
