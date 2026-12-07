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
 * Options of the ordered-list-numbering rule.
 *
 * `style` is how the items of an ordered list are numbered after the first
 * one, whose number is the start of the list and is never reported:
 * `ordered` counts up by one (1, 2, 3), `one` repeats the first number
 * (1, 1, 1). The default, `consistent`, reads each list: one when its
 * second item repeats the first number, ordered otherwise, as markdownlint
 * MD029 one_or_ordered.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class OrderedListNumberingOptions implements LintRuleOptions
{
    public function __construct(
        public string $style = 'consistent',
    ) {
        if (!\in_array($style, ['consistent', 'ordered', 'one'], true)) {
            throw new InvalidMarkdownArgumentException(\sprintf('Ordered list numbering style must be consistent, ordered or one, "%s" given.', $style));
        }
    }
}
