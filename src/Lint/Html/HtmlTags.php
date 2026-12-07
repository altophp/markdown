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

namespace Alto\Markdown\Lint\Html;

use Alto\Markdown\DocumentModel;
use Alto\Markdown\Source\SourceRange;

/**
 * Finds the opening tags of an HTML fragment: an HTML block or one inline
 * HTML node. Comments are skipped, and so are closing tags, declarations
 * and processing instructions.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class HtmlTags
{
    private const string TAG = '/<([A-Za-z][A-Za-z0-9-]*)((?:\s+[^\s"\'>\/=]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+))?)*)\s*\/?>/';
    private const string ATTRIBUTE = '/([^\s"\'>\/=]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?/';

    private function __construct() {}

    /**
     * @return list<HtmlTag>
     */
    public static function in(DocumentModel $model, SourceRange $range): array
    {
        $html = substr($model->source()->bytes, $range->startOffset, $range->endOffset - $range->startOffset);

        return self::scan($html, $range->startOffset);
    }

    /**
     * The URLs the fragment links to, such as the href of each <a> element.
     *
     * @param array<string, string> $attributes attribute that holds the URL, by element name
     *
     * @return list<array{string, SourceRange}> the URL and the range of its tag
     */
    public static function urls(DocumentModel $model, SourceRange $range, array $attributes): array
    {
        $urls = [];

        foreach (self::in($model, $range) as $tag) {
            $url = isset($attributes[$tag->name]) ? $tag->attribute($attributes[$tag->name]) : null;

            if (null !== $url) {
                $urls[] = [trim($url), $tag->range];
            }
        }

        return $urls;
    }

    /**
     * @param int $offset offset of the fragment in the source, added to the tag ranges
     *
     * @return list<HtmlTag>
     */
    public static function scan(string $html, int $offset = 0): array
    {
        if (!str_contains($html, '<')) {
            return [];
        }

        // Blank comments out, so that offsets stay those of the source.
        $html = (string) preg_replace_callback(
            '/<!--.*?(?:-->|$)/s',
            static fn(array $comment): string => str_repeat(' ', \strlen($comment[0])),
            $html,
        );
        preg_match_all(self::TAG, $html, $matches, \PREG_SET_ORDER | \PREG_OFFSET_CAPTURE);
        $tags = [];

        foreach ($matches as [$tag, $name, $attributes]) {
            $tags[] = new HtmlTag(
                strtolower($name[0]),
                self::attributes($attributes[0]),
                new SourceRange($offset + $tag[1], $offset + $tag[1] + \strlen($tag[0])),
            );
        }

        return $tags;
    }

    /**
     * @return array<string, string>
     */
    private static function attributes(string $source): array
    {
        preg_match_all(self::ATTRIBUTE, $source, $pairs, \PREG_SET_ORDER | \PREG_UNMATCHED_AS_NULL);
        $attributes = [];

        foreach ($pairs as $pair) {
            $name = strtolower((string) $pair[1]);

            // The first occurrence of an attribute wins, as in a browser.
            if (!isset($attributes[$name])) {
                $attributes[$name] = html_entity_decode($pair[2] ?? $pair[3] ?? $pair[4] ?? '', \ENT_QUOTES | \ENT_HTML5, 'UTF-8');
            }
        }

        return $attributes;
    }
}
