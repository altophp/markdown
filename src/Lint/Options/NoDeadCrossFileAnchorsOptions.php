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
 * Options of the no-dead-cross-file-anchors rule. `allow`, `htmlAnchors`
 * and `ignoreCase` mean what they mean for no-dead-anchor, applied to the
 * linked document. `root` is the directory that a path starting with "/"
 * resolves from, as for no-dead-relative-links; null skips these paths.
 * `html` also checks the `href` of `<a>` elements in inline HTML and HTML
 * blocks.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoDeadCrossFileAnchorsOptions implements LintRuleOptions
{
    /**
     * @var list<string>
     */
    public array $allow;

    /**
     * @param array<mixed> $allow fragments always accepted
     */
    public function __construct(
        array $allow = ['top'],
        public bool $htmlAnchors = true,
        public bool $ignoreCase = true,
        public ?string $root = null,
        public bool $html = true,
    ) {
        $this->allow = array_map(
            static fn(string $fragment): string => str_starts_with($fragment, '#') ? substr($fragment, 1) : $fragment,
            StringList::from($allow, 'Allowed fragments'),
        );
    }
}
