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
use Alto\Markdown\Lint\InlineKindFilter;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class NoEmptyLinksRule implements InlineKindFilter
{
    public function id(): string
    {
        return 'no-empty-links';
    }

    public function inlineKinds(): array
    {
        return ['link', 'image'];
    }

    public function inline(InlineEvent $event, RuleContext $context): iterable
    {
        // Decided before the generator: most events are not for this rule,
        // and a generator per event costs on large documents
        if (('link' !== $event->kind && 'image' !== $event->kind) || !$event->model instanceof ParsedDocumentModel) {
            return [];
        }

        return $this->checkInline($event, $event->model, $context);
    }

    /**
     * @return \Generator<LintProblem>
     */
    private function checkInline(InlineEvent $event, ParsedDocumentModel $model, RuleContext $context): \Generator
    {
        [$destination] = $model->inlinePayloadParts($event->blockId->ordinal, $event->id->inlineOrdinal);

        $image = 'image' === $event->kind;

        // "#" alone points at the current page, like an empty destination.
        if ('' !== $destination && ($image || '#' !== $destination)) {
            return;
        }

        yield new LintProblem(
            $this->id(),
            $image ? 'Image source must not be empty.' : 'Link destination must not be empty.',
            $event->range,
            severity: $context->config->severityFor($this->id()),
        );
    }
}
