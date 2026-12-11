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
use Alto\Markdown\Lint\Options\MaxHeadingLengthOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Traversal\BlockEvent;

/**
 * The length is the one of the rendered text: markers, link destinations
 * and emphasis delimiters do not count.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class MaxHeadingLengthRule implements BlockKindFilter, ConfigurableRule
{
    public function __construct(
        private MaxHeadingLengthOptions $options = new MaxHeadingLengthOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof MaxHeadingLengthOptions ? $options : new MaxHeadingLengthOptions());
    }

    public function id(): string
    {
        return 'max-heading-length';
    }

    public function blockKinds(): array
    {
        return ['atx-heading', 'setext-heading'];
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        if (!$event->model instanceof ParsedDocumentModel || !Headings::is($event)) {
            return [];
        }

        $ordinal = $event->id->ordinal;
        $max = $this->options->maxFor($event->model->headingLevel($ordinal));
        $length = Headings::length(trim($event->model->plainText($ordinal)));

        if ($length <= $max) {
            return [];
        }

        return [new LintProblem(
            $this->id(),
            \sprintf('Heading is %d characters long, more than %d.', $length, $max),
            $event->range,
            severity: $context->config->severityFor($this->id()),
        )];
    }
}
