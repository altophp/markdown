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

namespace Alto\Markdown\Operation;

use Alto\Markdown\Document\ParsedDocumentModel;
use Alto\Markdown\DocumentModel;
use Alto\Markdown\Parser\ParseTape;
use Alto\Markdown\Source\SourceRange;

/**
 * The source patch that makes a document end with exactly one line ending:
 * append the dominant line ending when there is none, or remove the empty
 * (or whitespace-only) lines that follow the last one.
 *
 * Empty lines that belong to the last block are kept: an unclosed fenced code
 * block or HTML block runs to the end of the input, and its blank lines are
 * content.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class FinalNewlineOperationFactory
{
    public function create(DocumentModel $model, string $description): ?SourcePatchOperation
    {
        $bytes = $model->source()->bytes;

        if ('' === $bytes) {
            return null;
        }

        if (!str_ends_with($bytes, "\n") && !str_ends_with($bytes, "\r")) {
            // A last line of only spaces and tabs goes, instead of getting a
            // line ending that would leave a blank line to remove next time.
            $lastLineStart = \strlen(rtrim($bytes, " \t"));

            if ($lastLineStart > 0 && \in_array($bytes[$lastLineStart - 1], ["\n", "\r"], true)) {
                $range = $this->extraLineEndings($model, $bytes);

                if (null !== $range) {
                    return new SourcePatchOperation(new SourcePatch($range, '', $range, $description));
                }
            }

            $offset = \strlen($bytes);
            $range = new SourceRange($offset, $offset);

            return new SourcePatchOperation(new SourcePatch(
                $range,
                $model->source()->dominantEol->value,
                $range,
                $description,
            ));
        }

        $range = $this->extraLineEndings($model, $bytes);

        return null === $range ? null : new SourcePatchOperation(new SourcePatch($range, '', $range, $description));
    }

    /**
     * The line endings after the first one that ends the last line, or null
     * when there is a single one or the last block owns them.
     */
    private function extraLineEndings(DocumentModel $model, string $bytes): ?SourceRange
    {
        $length = \strlen($bytes);
        // Lines holding only spaces and tabs count as empty: their
        // whitespace goes with them.
        $contentEnd = \strlen(rtrim($bytes, "\r\n \t"));
        $runStart = $contentEnd + strcspn($bytes, "\r\n", $contentEnd);
        $keep = "\r\n" === substr($bytes, $runStart, 2) ? 2 : 1;
        $extraStart = $runStart + $keep;

        // Block ranges come from the parsed tape: other models only get the
        // missing line ending.
        if ($extraStart >= $length || !$model instanceof ParsedDocumentModel) {
            return null;
        }

        $last = ParseTape::NONE;

        for ($child = $model->firstChildOrdinal($model->rootNodeId()->ordinal); ParseTape::NONE !== $child; $child = $model->nextSiblingOrdinal($child)) {
            $last = $child;
        }

        if (ParseTape::NONE !== $last && $model->range($model->currentNodeId($last))->endOffset > $extraStart) {
            return null;
        }

        return new SourceRange($extraStart, $length);
    }
}
