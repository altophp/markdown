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

use Alto\Markdown\DocumentModel;
use Alto\Markdown\Formatter\ParagraphLayout;
use Alto\Markdown\Lint\AfterTraversalRule;
use Alto\Markdown\Lint\BlockRule;
use Alto\Markdown\Lint\ConfigurableRule;
use Alto\Markdown\Lint\InlineRule;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\ParagraphLayoutOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Operation\SourcePatch;
use Alto\Markdown\Operation\SourcePatchOperation;
use Alto\Markdown\Traversal\BlockEvent;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class ParagraphLayoutRule implements AfterTraversalRule, BlockRule, InlineRule, ConfigurableRule
{
    /**
     * @var list<BlockEvent>
     */
    private array $events = [];

    /**
     * @var list<InlineEvent>
     */
    private array $inlineEvents = [];

    public function __construct(
        private readonly ParagraphLayoutOptions $options = new ParagraphLayoutOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof ParagraphLayoutOptions ? $options : new ParagraphLayoutOptions());
    }

    public function id(): string
    {
        return 'paragraph-layout';
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        $this->events[] = $event;

        return [];
    }

    public function inline(InlineEvent $event, RuleContext $context): iterable
    {
        $this->inlineEvents[] = $event;

        return [];
    }

    public function afterTraversal(DocumentModel $model, RuleContext $context): iterable
    {
        $events = $this->events;
        $inlineEvents = $this->inlineEvents;
        $this->events = [];
        $this->inlineEvents = [];

        $width = $this->options->width ?? 0;

        if (0 === $width && !$this->options->indent) {
            return;
        }

        foreach (new ParagraphLayout($width)->findings($model, $events, $inlineEvents) as [$range, $replacement, $reason]) {
            if (ParagraphLayout::INDENT === $reason && !$this->options->indent) {
                continue;
            }

            yield new LintProblem(
                $this->id(),
                ParagraphLayout::INDENT === $reason
                    ? 'Paragraph line must not be indented.'
                    : \sprintf('Paragraph must be wrapped at %d characters.', $width),
                $range,
                new SourcePatchOperation(new SourcePatch($range, $replacement, $range, ParagraphLayout::INDENT === $reason ? 'trim paragraph indentation' : 'wrap paragraph')),
                severity: $context->config->severityFor($this->id()),
            );
        }
    }
}
