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
 * Options of the list-marker-style rule.
 *
 * `style` is the bullet marker every bullet list item must use: `dash`
 * (-), `asterisk` (*) or `plus` (+). The default, `consistent`, takes the
 * marker of the first bullet item of the document, as markdownlint MD004.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class ListMarkerStyleOptions implements LintRuleOptions
{
    public const array MARKERS = ['dash' => '-', 'asterisk' => '*', 'plus' => '+'];

    public function __construct(
        public string $style = 'consistent',
    ) {
        if ('consistent' !== $style && !isset(self::MARKERS[$style])) {
            throw new InvalidMarkdownArgumentException(\sprintf('List marker style must be consistent, dash, asterisk or plus, "%s" given.', $style));
        }
    }
}
