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

use Alto\Markdown\Lint\Html\HtmlTags;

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
    private function __construct() {}

    /**
     * @return list<string> the anchors, entity references decoded
     */
    public static function collect(string $html): array
    {
        $anchors = [];

        foreach (HtmlTags::scan($html) as $tag) {
            foreach ('a' === $tag->name ? ['id', 'name'] : ['id'] as $attribute) {
                $value = $tag->attribute($attribute) ?? '';

                if ('' !== $value) {
                    $anchors[] = $value;
                }
            }
        }

        return $anchors;
    }
}
