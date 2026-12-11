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
 * Options of the front-matter-allowed-keys rule.
 *
 * `keys` lists the top-level keys the front matter may define. Null, the
 * default, accepts any key.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class FrontMatterAllowedKeysOptions implements LintRuleOptions
{
    /**
     * @var list<string>|null
     */
    public ?array $keys;

    /**
     * @param array<mixed>|null $keys top-level keys accepted, or null for any
     */
    public function __construct(
        ?array $keys = null,
    ) {
        $this->keys = null === $keys ? null : StringList::from($keys, 'Allowed front matter keys');
    }
}
