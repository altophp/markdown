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

namespace Alto\Markdown\Formatter\Pass;

use Alto\Markdown\DocumentModel;
use Alto\Markdown\Formatter\BlockEventCollector;
use Alto\Markdown\Formatter\FormatResult;
use Alto\Markdown\Formatter\FormattingLevel;
use Alto\Markdown\Formatter\FormattingPass;
use Alto\Markdown\Formatter\ParagraphLayout;
use Alto\Markdown\Render\MarkdownStyle;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class ParagraphIndentFormattingPass implements FormattingPass
{
    public function level(): FormattingLevel
    {
        return FormattingLevel::Block;
    }

    public function format(DocumentModel $model, MarkdownStyle $style): FormatResult
    {
        // With a width, the wrap pass rewrites the indentation itself.
        if (!$style->normalizeParagraphIndent || $style->wrapWidth > 0) {
            return new FormatResult();
        }

        return new FormatResult(new ParagraphLayout()->operations(
            $model,
            BlockEventCollector::collect($model),
            BlockEventCollector::collectInlines($model),
            'trim paragraph indentation',
        ));
    }
}
