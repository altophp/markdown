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

namespace Alto\Markdown\Lint\Rule;

/**
 * Reads the marker of a list item back from the start of its content.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class ListMarker
{
    private function __construct() {}

    /**
     * Offset of the bullet marker (-, + or *), null for an ordered item.
     */
    public static function bulletOffset(string $bytes, int $contentStart): ?int
    {
        $offset = self::markerEnd($bytes, $contentStart) - 1;

        return $offset >= 0 && str_contains('-+*', $bytes[$offset]) ? $offset : null;
    }

    /**
     * The number of an ordered item and the byte range of its digits, null
     * for a bullet item.
     *
     * @return array{int, int, int}|null number, start and end offsets
     */
    public static function ordered(string $bytes, int $contentStart): ?array
    {
        $delimiter = self::markerEnd($bytes, $contentStart) - 1;

        if ($delimiter < 1 || ('.' !== $bytes[$delimiter] && ')' !== $bytes[$delimiter])) {
            return null;
        }

        $start = $delimiter;

        while ($start > 0 && ctype_digit($bytes[$start - 1])) {
            --$start;
        }

        if ($start === $delimiter) {
            return null;
        }

        return [(int) substr($bytes, $start, $delimiter - $start), $start, $delimiter];
    }

    /**
     * The byte range of the marker, digits and delimiter of an ordered item
     * included, and whether the item is ordered.
     *
     * @return array{int, int, bool}|null start and end offsets, whether ordered; null when no marker precedes the content
     */
    public static function range(string $bytes, int $contentStart): ?array
    {
        $bullet = self::bulletOffset($bytes, $contentStart);

        if (null !== $bullet) {
            return [$bullet, $bullet + 1, false];
        }

        $ordered = self::ordered($bytes, $contentStart);

        return null === $ordered ? null : [$ordered[1], $ordered[2] + 1, true];
    }

    /**
     * Offset just after the marker: the content start, less the spaces
     * that separate it from the marker.
     */
    private static function markerEnd(string $bytes, int $contentStart): int
    {
        $offset = $contentStart;

        while ($offset > 0 && (' ' === $bytes[$offset - 1] || "\t" === $bytes[$offset - 1])) {
            --$offset;
        }

        return $offset;
    }
}
