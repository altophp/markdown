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
 * Groups the list items of a traversal by list.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class ListItems
{
    private function __construct() {}

    /**
     * @return array<int, list<int>> event indexes of the items, keyed by the event index of their list
     */
    public static function byList(BlockLines $blocks): array
    {
        $lists = [];

        foreach ($blocks->events as $index => $event) {
            $parent = $blocks->parent($index);

            if ('list-item' === $event->kind->name && null !== $parent && 'list' === $blocks->events[$parent]->kind->name) {
                $lists[$parent][] = $index;
            }
        }

        return $lists;
    }
}
