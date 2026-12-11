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
use Alto\Markdown\Lint\ConfigurableRule;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\SingleH1Options;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Traversal\BlockEvent;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class SingleH1Rule implements ConfigurableRule, BlockKindFilter
{
    /**
     * Whether the title is already taken, by a level 1 heading or by the
     * front matter. Null until the first heading is seen.
     */
    private ?bool $seenTitle = null;

    private bool $frontMatterTitle = false;

    public function __construct(
        private readonly SingleH1Options $options = new SingleH1Options(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof SingleH1Options ? $options : new SingleH1Options());
    }

    public function id(): string
    {
        return 'single-h1';
    }

    public function blockKinds(): array
    {
        return ['atx-heading', 'setext-heading'];
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        // Decided before the generator: most events are not for this rule,
        // and a generator per event costs on large documents
        if (!$event->model instanceof ParsedDocumentModel || !$this->isHeading($event)) {
            return [];
        }

        return $this->checkEnterBlock($event, $event->model, $context);
    }

    /**
     * @return \Generator<LintProblem>
     */
    private function checkEnterBlock(BlockEvent $event, ParsedDocumentModel $model, RuleContext $context): \Generator
    {
        $ordinal = $event->id->ordinal;

        // An empty heading renders no title.
        if (1 !== $model->headingLevel($ordinal) || '' === trim($model->plainText($ordinal))) {
            return;
        }

        if (null === $this->seenTitle) {
            $this->frontMatterTitle = FrontMatterTitle::isDeclared($model, $this->options->frontMatterTitle, $this->options->frontMatterDecoder);
            $this->seenTitle = $this->frontMatterTitle;
        }

        if (!$this->seenTitle) {
            $this->seenTitle = true;

            return;
        }

        yield new LintProblem(
            $this->id(),
            $this->frontMatterTitle
                ? 'Document must contain a single top-level heading: the front matter title is one.'
                : 'Document must contain a single top-level heading.',
            $event->range,
            severity: $context->config->severityFor($this->id()),
        );
    }

    private function isHeading(BlockEvent $event): bool
    {
        return 'atx-heading' === $event->kind->name || 'setext-heading' === $event->kind->name;
    }
}
