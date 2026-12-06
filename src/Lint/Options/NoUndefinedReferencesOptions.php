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
use Alto\Markdown\Parser\ReferenceMap;

/**
 * Options of the no-undefined-references rule.
 *
 * `shortcutSyntax` also checks the shortcut form `[label]`. It is off by
 * default: square brackets around plain words are common in prose, and
 * CommonMark renders them as text when no definition matches.
 *
 * `ignoredLabels` lists labels that are never reported, compared the way
 * CommonMark matches labels (case and inner whitespace ignored). The
 * default `x` keeps a task list marker written outside a list, such as
 * `[x] done`, quiet when shortcut-syntax is on.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoUndefinedReferencesOptions implements LintRuleOptions
{
    /**
     * @var list<string>
     */
    public array $ignoredLabels;

    /**
     * @param array<mixed> $ignoredLabels labels never reported
     */
    public function __construct(
        public bool $shortcutSyntax = false,
        array $ignoredLabels = ['x'],
    ) {
        $labels = [];

        foreach ($ignoredLabels as $label) {
            if (!\is_string($label)) {
                throw new InvalidMarkdownArgumentException(\sprintf('Ignored labels must be strings, %s given.', get_debug_type($label)));
            }

            $labels[] = $label;
        }

        $this->ignoredLabels = $labels;
    }

    /**
     * @internal
     */
    public function ignores(string $label): bool
    {
        $normalized = ReferenceMap::normalize($label);

        foreach ($this->ignoredLabels as $ignored) {
            if (ReferenceMap::normalize($ignored) === $normalized) {
                return true;
            }
        }

        return false;
    }
}
