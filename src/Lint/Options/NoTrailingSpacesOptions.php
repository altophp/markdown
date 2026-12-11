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
 * Options of the no-trailing-spaces rule.
 *
 * `hardBreakSpaces` is the number of trailing spaces accepted as a hard
 * break inside a paragraph (2 by default, as markdownlint MD009). A hard
 * break with another count is reported and the fix writes that number. With
 * 0, every hard break made of spaces is reported and the fix writes a
 * backslash hard break, which renders the same.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoTrailingSpacesOptions implements LintRuleOptions
{
    public function __construct(
        public int $hardBreakSpaces = 2,
    ) {
        if (1 === $hardBreakSpaces || $hardBreakSpaces < 0) {
            throw new InvalidMarkdownArgumentException(\sprintf('Hard break spaces must be 0 or at least 2, %d given.', $hardBreakSpaces));
        }
    }
}
