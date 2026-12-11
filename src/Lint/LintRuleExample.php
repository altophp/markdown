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
 * Markdown that a rule reports, and the same content written so that it
 * does not. `options` holds the option values, in configuration form, that
 * the rule needs to report the example; empty when the defaults do.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class LintRuleExample
{
    /**
     * @param array<string, mixed> $options
     */
    public function __construct(
        public string $invalid,
        public string $valid,
        public array $options = [],
    ) {}
}
