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

use Alto\Markdown\Source\SourceRange;

/**
 * A top-level key of the front matter, as found by the line scan.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class FrontMatterKey
{
    /**
     * @param string      $name   the key, without quotes; for a dotted TOML key or table, its first part
     * @param SourceRange $range  the key as written, quotes included
     * @param bool        $single whether the line defines the whole key, so that a second definition is a duplicate
     */
    public function __construct(
        public string $name,
        public SourceRange $range,
        public bool $single,
    ) {}
}
