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
use Alto\Markdown\Lint\Options\MaxHeadingDepthOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Traversal\BlockEvent;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class MaxHeadingDepthRule implements BlockKindFilter, ConfigurableRule
{
    public function __construct(
        private MaxHeadingDepthOptions $options = new MaxHeadingDepthOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof MaxHeadingDepthOptions ? $options : new MaxHeadingDepthOptions());
    }

    public function id(): string
    {
        return 'max-heading-depth';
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

        $level = $event->model->headingLevel($event->id->ordinal);

        if ($level <= $this->options->max) {
            return [];
        }

        return [new LintProblem(
            $this->id(),
            \sprintf('Heading level %d is deeper than the maximum of %d.', $level, $this->options->max),
            $event->range,
            severity: $context->config->severityFor($this->id()),
        )];
    }
}
