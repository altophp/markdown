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
use Alto\Markdown\Lint\Options\HeadingPunctuationOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Operation\SourcePatch;
use Alto\Markdown\Operation\SourcePatchOperation;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * Only plain text ends a heading here: a heading that ends with a code
 * span, a link, emphasis or an entity reference (&amp;) is not reported.
 * The fix removes the punctuation and the spaces before it, unless the
 * punctuation is escaped or is the whole heading.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class HeadingPunctuationRule implements AfterTraversalRule, BlockKindFilter, ConfigurableRule, InlineRule
{
    /**
     * @var array<int, BlockEvent> headings by block ordinal
     */
    private array $headings = [];

    /**
     * @var array<int, InlineEvent> the inline event that ends each heading, by block ordinal
     */
    private array $last = [];

    /**
     * @var list<string>
     */
    private readonly array $punctuation;

    public function __construct(
        HeadingPunctuationOptions $options = new HeadingPunctuationOptions(),
    ) {
        $this->punctuation = Headings::characters($options->punctuation);
    }

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof HeadingPunctuationOptions ? $options : new HeadingPunctuationOptions());
    }

    public function id(): string
    {
        return 'heading-punctuation';
    }

    public function blockKinds(): array
    {
        return ['atx-heading', 'setext-heading'];
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        if (Headings::is($event)) {
            $this->headings[$event->id->ordinal] = $event;
        }

        return [];
    }

    public function inline(InlineEvent $event, RuleContext $context): iterable
    {
        $ordinal = $event->blockId->ordinal;

        if (!isset($this->headings[$ordinal])) {
            return [];
        }

        // Events come in document order: an event that ends where the
        // previous one ends is nested in it.
        $previous = $this->last[$ordinal] ?? null;

        if (null === $previous || $event->range->endOffset >= $previous->range->endOffset) {
            $this->last[$ordinal] = $event;
        }

        return [];
    }

    public function afterTraversal(DocumentModel $model, RuleContext $context): iterable
    {
        $headings = $this->headings;
        $endings = $this->last;
        $this->headings = [];
        $this->last = [];
        $bytes = $model->source()->bytes;

        foreach ($endings as $ordinal => $text) {
            if ('text' !== $text->kind) {
                continue;
            }

            $source = substr($bytes, $text->range->startOffset, $text->range->endOffset - $text->range->startOffset);
            $run = $this->trailingPunctuation($source);

            if ('' === $run || 1 === preg_match('/&(?:#[0-9]+|#[xX][0-9a-fA-F]+|[A-Za-z][A-Za-z0-9]*);$/', $source)) {
                continue;
            }

            $kept = substr($source, 0, -\strlen($run));
            $trimmed = rtrim($kept, " \t");
            $start = $text->range->startOffset + \strlen($trimmed);
            $range = new SourceRange($start, $text->range->endOffset);
            $headingStart = $headings[$ordinal]->range->startOffset;
            $fixable = !str_ends_with($kept, '\\') && '' !== trim(substr($bytes, $headingStart, $start - $headingStart), " \t#")
                // In an ATX heading, a "#" run left at the end would close it.
                && !('atx-heading' === $headings[$ordinal]->kind->name && 1 === preg_match('/(?:^|[ \t])#+$/', $trimmed));

            yield new LintProblem(
                $this->id(),
                \sprintf('Heading must not end with punctuation "%s".', $run),
                $range,
                $fixable ? new SourcePatchOperation(new SourcePatch($range, '', $range, 'remove trailing heading punctuation')) : null,
                severity: $context->config->severityFor($this->id()),
            );
        }
    }

    private function trailingPunctuation(string $text): string
    {
        $run = '';
        $characters = Headings::characters($text);

        for ($index = \count($characters) - 1; $index >= 0 && \in_array($characters[$index], $this->punctuation, true); --$index) {
            $run = $characters[$index] . $run;
        }

        return $run;
    }
}
