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
 * Options of the no-dead-anchor rule.
 *
 * `allow` lists fragments that are always valid, written with or without the
 * leading "#". The default accepts "top", which browsers resolve to the top
 * of the page. An empty fragment ("#") is never reported by this rule:
 * no-empty-links reports it.
 *
 * `htmlAnchors` counts the `id` attribute of any HTML element and the `name`
 * attribute of an `<a>` element, in HTML blocks and inline HTML, as targets.
 *
 * `ignoreCase` compares fragments without case, and is on by default.
 * Heading anchors are lowercase, yet documents hosted on GitHub commonly
 * link "#FrameworkBundle" to a "FrameworkBundle" heading (Symfony UPGRADE
 * files, for instance), and GitHub scrolls to it. Turn it off where the
 * target only matches ids with case, as a browser does with a plain id.
 *
 * `html` also checks the `href` of `<a>` elements in inline HTML and HTML
 * blocks.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoDeadAnchorOptions implements LintRuleOptions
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
        public bool $html = true,
    ) {
        $fragments = [];

        foreach ($allow as $fragment) {
            if (!\is_string($fragment)) {
                throw new InvalidMarkdownArgumentException(\sprintf('Allowed fragments must be strings, %s given.', get_debug_type($fragment)));
            }

            $fragments[] = str_starts_with($fragment, '#') ? substr($fragment, 1) : $fragment;
        }

        $this->allow = $fragments;
    }
}
