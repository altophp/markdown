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
use Alto\Markdown\Render\MarkdownStyle;

/**
 * Options of the paragraph-layout rule.
 *
 * `indent` reports whitespace Markdown ignores at the start of paragraph
 * lines. `width` also reports paragraphs not wrapped at that many
 * characters; null, the default, leaves the line breaks alone.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class ParagraphLayoutOptions implements LintRuleOptions
{
    public function __construct(
        public ?int $width = null,
        public bool $indent = true,
    ) {
        if (null !== $width && $width < MarkdownStyle::MIN_WRAP_WIDTH) {
            throw new InvalidMarkdownArgumentException(\sprintf('Wrap width must be at least %d, %d given.', MarkdownStyle::MIN_WRAP_WIDTH, $width));
        }
    }
}
