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

namespace Alto\Markdown\Document;

/**
 * GitHub heading anchors, as github.com and github-slugger compute them.
 *
 * 1. Lowercase the text (Unicode lowercase, not case folding: "ß" stays).
 * 2. Remove every character that is not a letter, a mark, a decimal digit,
 *    connector punctuation ("_"), a hyphen-minus or a space.
 * 3. Replace each space with a hyphen. Runs are not collapsed: "a  b" gives
 *    "a--b" and "a - b" gives "a---b".
 *
 * Duplicate suffixes ("-1", "-2") are allocated by GitHubSlugSequence.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class GitHubSlugger
{
    public static function slug(string $text): string
    {
        $slug = mb_strtolower(trim($text), 'UTF-8');
        $slug = preg_replace('/[^\p{L}\p{M}\p{Nd}\p{Pc} -]+/u', '', $slug) ?? $slug;

        return str_replace(' ', '-', $slug);
    }

    private function __construct() {}
}
