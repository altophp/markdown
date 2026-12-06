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

use Alto\Markdown\Parser\CaseFold;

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
    /**
     * Code points whose case fold differs from their lowercase form, mapped
     * to the lowercase form. Lowercase letters are never folded (see
     * lowercase()), so only non-lowercase code points need an entry: the
     * combining ypogegrammeni, capital sharp s, and Greek capitals with
     * prosgegrammeni.
     *
     * @var array<int, string>
     */
    private const array LOWERCASE_OVERRIDES = [
        0x0345 => "\u{0345}",
        0x1E9E => "\u{00DF}",
        0x1F88 => "\u{1F80}",
        0x1F89 => "\u{1F81}",
        0x1F8A => "\u{1F82}",
        0x1F8B => "\u{1F83}",
        0x1F8C => "\u{1F84}",
        0x1F8D => "\u{1F85}",
        0x1F8E => "\u{1F86}",
        0x1F8F => "\u{1F87}",
        0x1F98 => "\u{1F90}",
        0x1F99 => "\u{1F91}",
        0x1F9A => "\u{1F92}",
        0x1F9B => "\u{1F93}",
        0x1F9C => "\u{1F94}",
        0x1F9D => "\u{1F95}",
        0x1F9E => "\u{1F96}",
        0x1F9F => "\u{1F97}",
        0x1FA8 => "\u{1FA0}",
        0x1FA9 => "\u{1FA1}",
        0x1FAA => "\u{1FA2}",
        0x1FAB => "\u{1FA3}",
        0x1FAC => "\u{1FA4}",
        0x1FAD => "\u{1FA5}",
        0x1FAE => "\u{1FA6}",
        0x1FAF => "\u{1FA7}",
        0x1FBC => "\u{1FB3}",
        0x1FCC => "\u{1FC3}",
        0x1FFC => "\u{1FF3}",
    ];

    public static function slug(string $text): string
    {
        $slug = self::lowercase(trim($text));
        $slug = preg_replace('/[^\p{L}\p{M}\p{Nd}\p{Pc} -]+/u', '', $slug) ?? $slug;

        return str_replace(' ', '-', $slug);
    }

    /**
     * Unicode lowercase without mbstring: the case fold of every code point
     * that is not already a lowercase letter, with the few exceptions where
     * folding and lowercasing disagree.
     */
    private static function lowercase(string $text): string
    {
        if (1 !== preg_match('/[\x80-\xFF]/', $text)) {
            return strtolower($text);
        }

        return preg_replace_callback(
            '/[^\p{Ll}\x00-\x7F]/u',
            static function (array $match): string {
                $codepoint = self::codepoint($match[0]);

                if (isset(self::LOWERCASE_OVERRIDES[$codepoint])) {
                    return self::LOWERCASE_OVERRIDES[$codepoint];
                }

                return CaseFold::fold($match[0]);
            },
            strtolower($text),
        ) ?? strtolower($text);
    }

    private static function codepoint(string $character): int
    {
        $lead = \ord($character[0]);

        return match (\strlen($character)) {
            2 => (($lead & 0x1F) << 6) | (\ord($character[1]) & 0x3F),
            3 => (($lead & 0x0F) << 12) | ((\ord($character[1]) & 0x3F) << 6) | (\ord($character[2]) & 0x3F),
            default => (($lead & 0x07) << 18) | ((\ord($character[1]) & 0x3F) << 12) | ((\ord($character[2]) & 0x3F) << 6) | (\ord($character[3]) & 0x3F),
        };
    }

    private function __construct() {}
}
