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
 * Options of the no-missing-images rule, read as those of
 * no-dead-relative-links: `root` for sources starting with "/" (null skips
 * them), `ignore` glob patterns, and `caseSensitive`. `html` also checks
 * the `src` of `<img>` and `<source>` elements in inline HTML and HTML
 * blocks.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoMissingImagesOptions implements LintRuleOptions
{
    /**
     * @var list<string>
     */
    public array $ignore;

    /**
     * @param array<mixed> $ignore glob patterns of image paths never checked
     */
    public function __construct(
        public ?string $root = null,
        array $ignore = [],
        public bool $caseSensitive = true,
        public bool $html = true,
    ) {
        $this->ignore = StringList::from($ignore, 'Ignore patterns');
    }
}
