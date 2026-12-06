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

namespace Alto\Markdown\Lint;

/**
 * One option of a configurable rule.
 *
 * `name` is the configuration key (kebab-case), `parameter` the matching
 * constructor parameter of the rule's LintRuleOptions class. `type` is the
 * PHP type of the parameter, such as `string`, `?string` or `bool`.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class LintRuleOption
{
    public function __construct(
        public string $name,
        public string $parameter,
        public string $type,
        public mixed $default,
        public string $description,
    ) {}
}
