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
 * Options of the front-matter-key-style rule.
 *
 * `style` is the case every top-level key must follow: `snake`
 * (`publish_date`, the default), `kebab` (`publish-date`) or `camel`
 * (`publishDate`). Keys start with a lowercase letter and hold lowercase
 * letters and digits, plus "_" (snake), "-" (kebab) or uppercase letters
 * (camel) between words.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class FrontMatterKeyStyleOptions implements LintRuleOptions
{
    public const array PATTERNS = [
        'snake' => '/^[a-z][a-z0-9]*(?:_[a-z0-9]+)*$/',
        'kebab' => '/^[a-z][a-z0-9]*(?:-[a-z0-9]+)*$/',
        'camel' => '/^[a-z][a-z0-9]*(?:[A-Z][a-z0-9]*)*$/',
    ];

    public function __construct(
        public string $style = 'snake',
    ) {
        if (!isset(self::PATTERNS[$style])) {
            throw new InvalidMarkdownArgumentException(\sprintf('Front matter key style must be snake, kebab or camel, "%s" given.', $style));
        }
    }
}
