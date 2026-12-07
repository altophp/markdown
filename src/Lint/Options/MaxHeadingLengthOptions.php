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
 * Options of the max-heading-length rule.
 *
 * `max` is the longest heading text accepted, in Unicode code points.
 * `perLevel` overrides it for some levels: `[1 => 50, 2 => 60]`, or
 * `{"1": 50, "2": 60}` in a configuration file.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class MaxHeadingLengthOptions implements LintRuleOptions
{
    /**
     * @var array<int, int> longest text accepted, by heading level
     */
    public array $perLevel;

    /**
     * @param array<mixed> $perLevel longest text accepted, keyed by heading level
     */
    public function __construct(
        public int $max = 60,
        array $perLevel = [],
    ) {
        self::assertLength($max);
        $lengths = [];

        foreach ($perLevel as $level => $length) {
            if (!\is_int($level) || $level < 1 || $level > 6) {
                throw new InvalidMarkdownArgumentException(\sprintf('Heading levels must be between 1 and 6, "%s" given.', $level));
            }

            if (!\is_int($length)) {
                throw new InvalidMarkdownArgumentException(\sprintf('Maximum heading length must be an integer, %s given.', get_debug_type($length)));
            }

            self::assertLength($length);
            $lengths[$level] = $length;
        }

        $this->perLevel = $lengths;
    }

    public function maxFor(int $level): int
    {
        return $this->perLevel[$level] ?? $this->max;
    }

    private static function assertLength(int $length): void
    {
        if ($length < 1) {
            throw new InvalidMarkdownArgumentException(\sprintf('Maximum heading length must be at least 1, %d given.', $length));
        }
    }
}
