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
 * Options of the no-inline-html rule.
 *
 * `allowedElements` lists the element names accepted, without case. The
 * default accepts the elements that Markdown has no syntax for and that
 * GitHub renders: responsive images (picture, source, img), line breaks,
 * disclosure widgets (details, summary), keys, superscripts and subscripts.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoInlineHtmlOptions implements LintRuleOptions
{
    /**
     * @var list<string> lowercase element names
     */
    public array $allowedElements;

    /**
     * @param array<mixed> $allowedElements element names accepted
     */
    public function __construct(
        array $allowedElements = ['picture', 'source', 'img', 'br', 'details', 'summary', 'kbd', 'sup', 'sub'],
    ) {
        $this->allowedElements = array_map(strtolower(...), StringList::from($allowedElements, 'Allowed elements'));
    }
}
