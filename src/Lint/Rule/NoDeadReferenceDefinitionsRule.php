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
use Alto\Markdown\Lint\AfterTraversalRule;
use Alto\Markdown\Lint\ConfigurableRule;
use Alto\Markdown\Lint\InlineKindFilter;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\NoDeadReferenceDefinitionsOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoDeadReferenceDefinitionsRule implements AfterTraversalRule, ConfigurableRule, InlineKindFilter
{
    public function __construct(
        private NoDeadReferenceDefinitionsOptions $options = new NoDeadReferenceDefinitionsOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self(
            $options instanceof NoDeadReferenceDefinitionsOptions ? $options : new NoDeadReferenceDefinitionsOptions(),
        );
    }

    public function id(): string
    {
        return 'no-dead-reference-definitions';
    }

    public function inlineKinds(): array
    {
        return [];
    }

    public function inline(InlineEvent $event, RuleContext $context): iterable
    {
        return [];
    }

    public function afterTraversal(DocumentModel $model, RuleContext $context): iterable
    {
        if (!$model instanceof ParsedDocumentModel) {
            return;
        }

        $unused = array_flip($model->unusedReferenceLabels());

        if ([] === $unused) {
            return;
        }

        $kind = $model->coreNodeKind('link-reference-definition');
        $removal = new ReferenceDefinitionRemoval($model);

        foreach ($model->queryHandlesByKindIds([$kind->id], true) as $handle) {
            $label = $model->referenceDefinitionLabel($handle->id()->ordinal);

            if (null === $label || !isset($unused[$label])) {
                continue;
            }

            if ($this->options->ignoreComments && '#' === ($model->referenceMap()->lookup($label)['destination'] ?? null)) {
                continue;
            }

            yield new LintProblem(
                $this->id(),
                \sprintf('Link reference definition "%s" is not used.', $label),
                $handle->range(),
                $removal->fix($handle->id()->ordinal, $handle->range(), 'remove unused link reference definition'),
                severity: $context->config->severityFor($this->id()),
            );
        }
    }
}
