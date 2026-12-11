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
 * Everything a frontend needs to list or explain a rule: identity, category,
 * descriptions, default severity, presets, fixability, options and an
 * example.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class LintRuleMetadata
{
    /**
     * Long description; the summary when the rule has none.
     */
    public string $description;

    /**
     * @param class-string<LintRuleOptions>|null $optionsClass
     * @param list<LintRuleOption>               $options      option schema with defaults, empty when the rule takes none
     * @param bool                               $crossFile    the rule checks other files: it needs a LinkContext, and reports nothing without one
     */
    public function __construct(
        public string $id,
        public string $summary,
        public LintSeverity $defaultSeverity,
        public bool $recommended,
        public bool $fixable,
        public LintRuleCategory $category = LintRuleCategory::Style,
        public ?string $optionsClass = null,
        string $description = '',
        public ?LintRuleExample $example = null,
        public array $options = [],
        public bool $crossFile = false,
    ) {
        $this->description = '' === $description ? $summary : $description;
    }
}
