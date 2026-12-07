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

use Alto\Markdown\Traversal\BlockEvent;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class Headings
{
    private function __construct() {}

    public static function is(BlockEvent $event): bool
    {
        return 'atx-heading' === $event->kind->name || 'setext-heading' === $event->kind->name;
    }

    /**
     * Length in Unicode code points; an invalid byte counts as one.
     */
    public static function length(string $text): int
    {
        return \strlen($text) - (int) preg_match_all('/[\x80-\xBF]/', $text);
    }

    /**
     * @return list<string> the code points of the string
     */
    public static function characters(string $characters): array
    {
        $split = preg_split('//u', $characters, -1, \PREG_SPLIT_NO_EMPTY);

        // Invalid UTF-8: one byte, one character.
        return false === $split ? str_split($characters) : $split;
    }
}
