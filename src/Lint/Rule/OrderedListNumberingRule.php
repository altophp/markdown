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
use Alto\Markdown\Lint\BlockRule;
use Alto\Markdown\Lint\ConfigurableRule;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\OrderedListNumberingOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Operation\SourcePatch;
use Alto\Markdown\Operation\SourcePatchOperation;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;

/**
 * The fix rewrites the number when it keeps its width, or when the item
 * holds a single line: a wider or narrower number on an item with more
 * lines would move its content column away from the continuation lines.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class OrderedListNumberingRule implements AfterTraversalRule, BlockRule, ConfigurableRule
{
    /**
     * @var list<BlockEvent>
     */
    private array $events = [];

    public function __construct(
        private readonly OrderedListNumberingOptions $options = new OrderedListNumberingOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof OrderedListNumberingOptions ? $options : new OrderedListNumberingOptions());
    }

    public function id(): string
    {
        return 'ordered-list-numbering';
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        $this->events[] = $event;

        return [];
    }

    public function afterTraversal(DocumentModel $model, RuleContext $context): iterable
    {
        $blocks = new BlockLines($model, $this->events);
        $this->events = [];
        $bytes = $model->source()->bytes;

        foreach (ListItems::byList($blocks) as $items) {
            $markers = [];

            foreach ($items as $item) {
                $marker = ListMarker::ordered($bytes, $blocks->events[$item]->range->startOffset);

                if (null === $marker) {
                    continue 2;
                }

                $markers[$item] = $marker;
            }

            if (\count($markers) < 2) {
                continue;
            }

            $numbers = array_column(array_values($markers), 0);
            $one = match ($this->options->style) {
                'one' => true,
                'ordered' => false,
                default => $numbers[0] === $numbers[1],
            };
            $position = 0;

            foreach ($markers as $item => [$number, $start, $end]) {
                $expected = $one ? $numbers[0] : $numbers[0] + $position;
                ++$position;

                if ($number === $expected) {
                    continue;
                }

                $range = new SourceRange($start, $end);
                $replacement = (string) $expected;
                $fixable = \strlen($replacement) === $end - $start || $blocks->firstLine($item) === $blocks->lastLine($item);

                yield new LintProblem(
                    $this->id(),
                    \sprintf('Ordered list item must be numbered %d, not %d.', $expected, $number),
                    $range,
                    $fixable ? new SourcePatchOperation(new SourcePatch($range, $replacement, $range, 'renumber ordered list item')) : null,
                    severity: $context->config->severityFor($this->id()),
                );
            }
        }
    }
}
