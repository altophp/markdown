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

namespace Alto\Markdown\Render\Block;

use Alto\Markdown\Document\ParsedDocumentModel;
use Alto\Markdown\Parser\ReferenceMap;
use Alto\Markdown\Render\RenderContext;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class LinkReferenceDefinitionPrinter implements BlockPrinter
{
    public function print(ParsedDocumentModel $model, int $ordinal, RenderContext $context): string
    {
        $normalized = $model->referenceDefinitionLabel($ordinal) ?? '';
        $definition = $model->referenceMap()->lookup($normalized);

        if (null === $definition) {
            return '';
        }

        $markdown = '[' . $this->label($model, $ordinal, $normalized) . ']: ' . $this->destination($definition['destination']);

        return null === $definition['title'] ? $markdown : $markdown . ' ' . $this->title($definition['title']);
    }

    // The label as written keeps its case; the normalized label is the fallback when the source no longer holds it.
    private function label(ParsedDocumentModel $model, int $ordinal, string $normalized): string
    {
        $range = $model->range($model->currentNodeId($ordinal));
        $source = substr($model->source()->bytes, $range->startOffset, $range->endOffset - $range->startOffset);

        if (1 === preg_match('/^[ \t]*\[((?:\\\\.|[^\\\\\]])*)\]:/s', $source, $match)
            && ReferenceMap::normalize($match[1]) === $normalized
        ) {
            return $match[1];
        }

        return $normalized;
    }

    private function destination(string $destination): string
    {
        $depth = 0;
        $balanced = true;

        for ($offset = 0, $length = \strlen($destination); $offset < $length; ++$offset) {
            $byte = $destination[$offset];

            if ('\\' === $byte) {
                ++$offset;
            } elseif ('(' === $byte) {
                ++$depth;
            } elseif (')' === $byte && --$depth < 0) {
                $balanced = false;
            }
        }

        if ('' !== $destination && $balanced && 0 === $depth && 1 !== preg_match('/[\x00-\x20<>]/', $destination)) {
            return $destination;
        }

        return '<' . $this->escapeUnescaped($destination, '<>') . '>';
    }

    private function title(string $title): string
    {
        return '"' . $this->escapeUnescaped($title, '"') . '"';
    }

    // Raw values keep their backslash escapes: escape only the delimiters left bare.
    private function escapeUnescaped(string $value, string $delimiters): string
    {
        $escaped = '';

        for ($offset = 0, $length = \strlen($value); $offset < $length; ++$offset) {
            $byte = $value[$offset];

            if ('\\' === $byte && $offset + 1 < $length) {
                $escaped .= $byte . $value[++$offset];
            } elseif (str_contains($delimiters, $byte)) {
                $escaped .= '\\' . $byte;
            } else {
                $escaped .= $byte;
            }
        }

        return $escaped;
    }
}
