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

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class StringList
{
    private function __construct() {}

    /**
     * @param array<mixed> $values
     *
     * @return list<string>
     *
     * @throws InvalidMarkdownArgumentException when a value is not a string
     */
    public static function from(array $values, string $what): array
    {
        $strings = [];

        foreach ($values as $value) {
            if (!\is_string($value)) {
                throw new InvalidMarkdownArgumentException(\sprintf('%s must be strings, %s given.', $what, get_debug_type($value)));
            }

            $strings[] = $value;
        }

        return $strings;
    }
}
