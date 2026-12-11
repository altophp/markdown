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

use Alto\Markdown\Source\SourceRange;

/**
 * An opening HTML tag found in the source.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class HtmlTag
{
    /**
     * @param string                $name       lowercase element name
     * @param array<string, string> $attributes values by lowercase name, entity references decoded, '' for an attribute without value
     */
    public function __construct(
        public string $name,
        public array $attributes,
        public SourceRange $range,
    ) {}

    public function attribute(string $name): ?string
    {
        return $this->attributes[$name] ?? null;
    }
}
