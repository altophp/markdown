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

use Alto\Markdown\Document\ParsedDocumentModel;
use Alto\Markdown\DocumentModel;
use Alto\Markdown\Lint\DocumentRule;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\RuleContext;

/**
 * CommonMark keeps the first definition of a label and ignores the later
 * ones. A later definition is reported, unless it and the first one are
 * both the comment idiom ([//]: # (comment)), which is meant to repeat.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoDuplicateReferenceDefinitionsRule implements DocumentRule
{
    /**
     * A definition whose destination is "#" (or "<#>"): the comment idiom.
     */
    private const string COMMENT = '/^[ \t]{0,3}\[(?:\\\\.|[^\\\\\[\]])*\]:[ \t]*(?:\r\n?|\n)?[ \t]*(?:#|<#>)(?:[ \t\r\n]|$)/';

    public function id(): string
    {
        return 'no-duplicate-reference-definitions';
    }

    public function checkDocument(DocumentModel $model, RuleContext $context): iterable
    {
        if (!$model instanceof ParsedDocumentModel) {
            return;
        }

        $kind = $model->coreNodeKind('link-reference-definition');
        $source = $model->source();
        $removal = null;
        $severity = null;

        /** @var array<string, array{int, bool}> $first line and comment flag of the first definition of each label */
        $first = [];

        foreach ($model->queryHandlesByKindIds([$kind->id], true) as $handle) {
            $label = $model->referenceDefinitionLabel($handle->id()->ordinal);

            if (null === $label) {
                continue;
            }

            $range = $handle->range();
            $comment = 1 === preg_match(self::COMMENT, substr($source->bytes, $range->startOffset, $range->endOffset - $range->startOffset));

            if (!isset($first[$label])) {
                $first[$label] = [$source->position($range->startOffset)->line, $comment];

                continue;
            }

            [$line, $firstIsComment] = $first[$label];

            if ($comment && $firstIsComment) {
                continue;
            }

            $removal ??= new ReferenceDefinitionRemoval($model);

            yield new LintProblem(
                $this->id(),
                \sprintf('Link reference definition "%s" is already defined on line %d; this one is ignored.', $label, $line),
                $range,
                $removal->fix($handle->id()->ordinal, $range, 'remove duplicate link reference definition'),
                severity: $severity ??= $context->config->severityFor($this->id()),
            );
        }
    }
}
