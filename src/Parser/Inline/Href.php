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

namespace Alto\Markdown\Parser\Inline;

/**
 * Destination handling shared by autolinks and links: percent-encoding
 * for href output (existing percent sequences pass through byte-wise),
 * and backslash-escape plus entity resolution for destinations and
 * titles, which are not inline content and decode here.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class Href
{
    private const string UNSAFE = '"<>[\\]^`{|}';

    /**
     * UNSAFE, the space, control bytes, DEL and every non-ASCII byte.
     */
    private const string ESCAPED = self::UNSAFE . ' ' . self::CONTROLS . self::HIGH;

    private const string CONTROLS = "\x00\x01\x02\x03\x04\x05\x06\x07\x08\x09\x0A\x0B\x0C\x0D\x0E\x0F\x10\x11\x12\x13\x14\x15\x16\x17\x18\x19\x1A\x1B\x1C\x1D\x1E\x1F\x7F";

    private const string HIGH = "\x80\x81\x82\x83\x84\x85\x86\x87\x88\x89\x8A\x8B\x8C\x8D\x8E\x8F\x90\x91\x92\x93\x94\x95\x96\x97\x98\x99\x9A\x9B\x9C\x9D\x9E\x9F\xA0\xA1\xA2\xA3\xA4\xA5\xA6\xA7\xA8\xA9\xAA\xAB\xAC\xAD\xAE\xAF\xB0\xB1\xB2\xB3\xB4\xB5\xB6\xB7\xB8\xB9\xBA\xBB\xBC\xBD\xBE\xBF\xC0\xC1\xC2\xC3\xC4\xC5\xC6\xC7\xC8\xC9\xCA\xCB\xCC\xCD\xCE\xCF\xD0\xD1\xD2\xD3\xD4\xD5\xD6\xD7\xD8\xD9\xDA\xDB\xDC\xDD\xDE\xDF\xE0\xE1\xE2\xE3\xE4\xE5\xE6\xE7\xE8\xE9\xEA\xEB\xEC\xED\xEE\xEF\xF0\xF1\xF2\xF3\xF4\xF5\xF6\xF7\xF8\xF9\xFA\xFB\xFC\xFD\xFE\xFF";

    private function __construct() {}

    public static function encode(string $url): string
    {
        // Most destinations need no escaping: one C-level scan says so
        if (\strlen($url) === strcspn($url, self::ESCAPED)) {
            return $url;
        }

        return (string) preg_replace_callback(
            '/[^\x21-\x7E]|["<>\[\\\\\]^`{|}]/',
            static fn(array $m): string => \sprintf('%%%02X', \ord($m[0])),
            $url,
        );
    }

    public static function resolve(string $text): string
    {
        if (false === strpbrk($text, '\\&')) {
            return $text;
        }

        // One left-to-right pass: an escaped "&" is a literal ampersand and
        // never starts an entity reference ("\&amp;" stays "&amp;").
        return preg_replace_callback(
            '/\\\\([!-\/:-@\[-`{-~])|&(?:([A-Za-z][A-Za-z0-9]{1,47})|#([0-9]{1,7})|#[xX]([0-9A-Fa-f]{1,6}));/',
            static function (array $m): string {
                if (null !== $m[1]) {
                    return $m[1];
                }

                if (null !== $m[2]) {
                    return HtmlEntities::decode($m[2]) ?? $m[0];
                }

                if (null !== $m[3]) {
                    return self::utf8((int) $m[3]);
                }

                return null !== $m[4] ? self::utf8((int) hexdec($m[4])) : $m[0];
            },
            $text,
            flags: \PREG_UNMATCHED_AS_NULL,
        ) ?? $text;
    }

    private static function utf8(int $code): string
    {
        if ($code <= 0 || $code > 0x10FFFF || ($code >= 0xD800 && $code <= 0xDFFF)) {
            return "\u{FFFD}";
        }

        if ($code < 0x80) {
            return \chr($code);
        }

        if ($code < 0x800) {
            return \chr(0xC0 | ($code >> 6)) . \chr(0x80 | ($code & 0x3F));
        }

        if ($code < 0x10000) {
            return \chr(0xE0 | ($code >> 12)) . \chr(0x80 | (($code >> 6) & 0x3F)) . \chr(0x80 | ($code & 0x3F));
        }

        return \chr(0xF0 | ($code >> 18)) . \chr(0x80 | (($code >> 12) & 0x3F)) . \chr(0x80 | (($code >> 6) & 0x3F)) . \chr(0x80 | ($code & 0x3F));
    }
}
