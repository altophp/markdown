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

namespace Alto\Markdown\Lint\Link;

/**
 * The anchors an HTML fragment declares: the id attribute of any element and
 * the name attribute of an <a> element. Comments are skipped.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class HtmlAnchors
{
    private const string TAG = '/<([A-Za-z][A-Za-z0-9-]*)((?:\s+[^\s"\'>\/=]+(?:\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s"\'=<>`]+))?)*)\s*\/?>/';
    private const string ATTRIBUTE = '/([^\s"\'>\/=]+)(?:\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s"\'=<>`]+)))?/';

    private function __construct() {}

    /**
     * @return list<string> the anchors, entity references decoded
     */
    public static function collect(string $html): array
    {
        $html = (string) preg_replace('/<!--.*?-->/s', '', $html);

        if (false === preg_match_all(self::TAG, $html, $tags, \PREG_SET_ORDER)) {
            return [];
        }

        $anchors = [];

        foreach ($tags as [, $element, $attributes]) {
            preg_match_all(self::ATTRIBUTE, $attributes, $pairs, \PREG_SET_ORDER | \PREG_UNMATCHED_AS_NULL);

            foreach ($pairs as $pair) {
                $name = strtolower($pair[1]);

                if ('id' !== $name && ('name' !== $name || 'a' !== strtolower($element))) {
                    continue;
                }

                $value = html_entity_decode($pair[2] ?? $pair[3] ?? $pair[4] ?? '', \ENT_QUOTES | \ENT_HTML5, 'UTF-8');

                if ('' !== $value) {
                    $anchors[] = $value;
                }
            }
        }

        return $anchors;
    }
}
