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
 * Options of the front-matter-required-keys rule.
 *
 * `keys` lists the top-level keys the front matter must define. With
 * `requireFrontMatter`, a document without front matter is reported when
 * `keys` is not empty; by default it is accepted.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class FrontMatterRequiredKeysOptions implements LintRuleOptions
{
    /**
     * @var list<string>
     */
    public array $keys;

    /**
     * @param array<mixed> $keys top-level keys required
     */
    public function __construct(
        array $keys = [],
        public bool $requireFrontMatter = false,
    ) {
        $this->keys = array_values(array_unique(StringList::from($keys, 'Required front matter keys')));
    }
}
