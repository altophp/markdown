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
use Alto\Markdown\Parser\ParseTape;
use Alto\Markdown\Render\RenderContext;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class ListPrinter implements BlockPrinter
{
    public function print(ParsedDocumentModel $model, int $ordinal, RenderContext $context): string
    {
        $items = [];
        $child = $model->firstChildOrdinal($ordinal);
        $number = $model->listStartNumber($ordinal);
        $loose = $model->listIsLoose($ordinal);
        $ordered = $model->listIsOrdered($ordinal);
        $listMarker = $context->listMarker($model, $ordinal);

        while (ParseTape::NONE !== $child) {
            $marker = $ordered ? $number . $listMarker : $listMarker;

            $items[] = $context->renderListItem($model, $child, $marker, $loose);
            $child = $model->nextSiblingOrdinal($child);
            ++$number;
        }

        return implode($loose ? "\n\n" : "\n", $items);
    }
}
