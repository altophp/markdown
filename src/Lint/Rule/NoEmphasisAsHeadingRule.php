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
use Alto\Markdown\Lint\AfterTraversalRule;
use Alto\Markdown\Lint\BlockKindFilter;
use Alto\Markdown\Lint\ConfigurableRule;
use Alto\Markdown\Lint\InlineRule;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\NoEmphasisAsHeadingOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Traversal\BlockEvent;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * As markdownlint MD036: a top-level paragraph of one line whose only
 * content is one emphasis or strong span of plain text.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class NoEmphasisAsHeadingRule implements AfterTraversalRule, BlockKindFilter, ConfigurableRule, InlineRule
{
    /**
     * @var array<int, BlockEvent> top-level paragraphs by block ordinal
     */
    private array $paragraphs = [];

    /**
     * @var array<int, list<InlineEvent>>
     */
    private array $inlines = [];

    /**
     * @var list<string>
     */
    private readonly array $punctuation;

    public function __construct(
        NoEmphasisAsHeadingOptions $options = new NoEmphasisAsHeadingOptions(),
    ) {
        $this->punctuation = Headings::characters($options->punctuation);
    }

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof NoEmphasisAsHeadingOptions ? $options : new NoEmphasisAsHeadingOptions());
    }

    public function id(): string
    {
        return 'no-emphasis-as-heading';
    }

    public function blockKinds(): array
    {
        return ['paragraph'];
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        if ('paragraph' === $event->kind->name && 1 === $event->depth) {
            $this->paragraphs[$event->id->ordinal] = $event;
        }

        return [];
    }

    public function inline(InlineEvent $event, RuleContext $context): iterable
    {
        if (isset($this->paragraphs[$event->blockId->ordinal])) {
            $this->inlines[$event->blockId->ordinal][] = $event;
        }

        return [];
    }

    public function afterTraversal(DocumentModel $model, RuleContext $context): iterable
    {
        $paragraphs = $this->paragraphs;
        $inlines = $this->inlines;
        $this->paragraphs = [];
        $this->inlines = [];
        $bytes = $model->source()->bytes;

        foreach ($inlines as $ordinal => $events) {
            $paragraph = $paragraphs[$ordinal];

            if (2 !== \count($events)
                || !\in_array($events[0]->kind, ['emphasis', 'strong'], true)
                || 'text' !== $events[1]->kind
                || $events[0]->range->startOffset !== $paragraph->range->startOffset
                || $events[0]->range->endOffset !== $paragraph->range->endOffset
            ) {
                continue;
            }

            $text = substr($bytes, $events[1]->range->startOffset, $events[1]->range->endOffset - $events[1]->range->startOffset);
            $characters = Headings::characters($text);

            if (str_contains($text, "\n") || str_contains($text, "\r") || \in_array(end($characters), $this->punctuation, true)) {
                continue;
            }

            yield new LintProblem(
                $this->id(),
                'Emphasis must not be used as a heading.',
                $paragraph->range,
                severity: $context->config->severityFor($this->id()),
            );
        }
    }
}
