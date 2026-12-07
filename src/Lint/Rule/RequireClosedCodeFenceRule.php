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
use Alto\Markdown\Lint\BlockKindFilter;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class RequireClosedCodeFenceRule implements BlockKindFilter
{
    public function id(): string
    {
        return 'require-closed-code-fence';
    }

    public function blockKinds(): array
    {
        return ['fenced-code'];
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        // Decided before the generator: most events are not for this rule,
        // and a generator per event costs on large documents
        if ('fenced-code' !== $event->kind->name || !$event->model instanceof ParsedDocumentModel) {
            return [];
        }

        return $this->checkEnterBlock($event, $event->model, $context);
    }

    /**
     * @return \Generator<LintProblem>
     */
    private function checkEnterBlock(BlockEvent $event, ParsedDocumentModel $model, RuleContext $context): \Generator
    {
        if ($model->codeBlockFenceIsClosed($event->id->ordinal)) {
            return;
        }

        $bytes = $model->source()->bytes;
        $start = $event->range->startOffset;
        $marker = $bytes[$start] ?? '';

        if ('`' !== $marker && '~' !== $marker) {
            return;
        }

        $end = $start + strspn($bytes, $marker, $start);

        yield new LintProblem(
            $this->id(),
            'Fenced code block must have a closing fence.',
            new SourceRange($start, $end),
            severity: $context->config->severityFor($this->id()),
        );
    }
}
