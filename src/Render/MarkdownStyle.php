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

namespace Alto\Markdown\Render;

use Alto\Markdown\Exception\InvalidMarkdownArgumentException;

/**
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class MarkdownStyle
{
    /**
     * Delimiter rows rewritten as "| --- | :---: |", other rows kept.
     */
    public const string TABLE_COMPACT = 'compact';

    /**
     * Every row rewritten with outer pipes and cells padded to the column width.
     */
    public const string TABLE_ALIGNED = 'aligned';

    /**
     * @param bool   $normalizeTableDelimiters whether top-level tables are rewritten at all
     * @param string $tableStyle               how they are rewritten: TABLE_COMPACT or TABLE_ALIGNED
     */
    public function __construct(
        public string $bulletMarker = '-',
        public string $fenceMarker = '`',
        public bool $finalNewline = true,
        public bool $normalizeBlankLines = true,
        public bool $normalizeHeadingSpacing = true,
        public string $orderedListDelimiter = '.',
        public bool $normalizeTableDelimiters = true,
        public bool $normalizeReferenceDefinitionSpacing = true,
        public string $tableStyle = self::TABLE_COMPACT,
        public bool $removeTrailingSpaces = true,
        public bool $normalizeFenceInfoSpacing = true,
    ) {
        if (!\in_array($this->bulletMarker, ['-', '*', '+'], true)) {
            throw new InvalidMarkdownArgumentException(\sprintf('Invalid bullet marker "%s" (expected -, *, or +).', $this->bulletMarker));
        }

        if (!\in_array($this->fenceMarker, ['`', '~'], true)) {
            throw new InvalidMarkdownArgumentException(\sprintf('Invalid fence marker "%s" (expected ` or ~).', $this->fenceMarker));
        }

        if (!\in_array($this->orderedListDelimiter, ['.', ')'], true)) {
            throw new InvalidMarkdownArgumentException(\sprintf('Invalid ordered-list delimiter "%s" (expected . or )).', $this->orderedListDelimiter));
        }

        if (!\in_array($this->tableStyle, [self::TABLE_COMPACT, self::TABLE_ALIGNED], true)) {
            throw new InvalidMarkdownArgumentException(\sprintf('Invalid table style "%s" (expected compact or aligned).', $this->tableStyle));
        }
    }

    public static function commonmark(): self
    {
        return new self();
    }

    public static function gfm(): self
    {
        return new self();
    }

    public static function github(): self
    {
        return new self();
    }
}
