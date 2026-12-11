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
use Alto\Markdown\Lint\BlockKindFilter;
use Alto\Markdown\Lint\ConfigurableRule;
use Alto\Markdown\Lint\Html\HtmlTags;
use Alto\Markdown\Lint\InlineKindFilter;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\NoInlineHtmlOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * Reports each opening tag, as markdownlint MD033. Comments and closing
 * tags are never reported.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoInlineHtmlRule implements BlockKindFilter, ConfigurableRule, InlineKindFilter
{
    public function __construct(
        private NoInlineHtmlOptions $options = new NoInlineHtmlOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof NoInlineHtmlOptions ? $options : new NoInlineHtmlOptions());
    }

    public function id(): string
    {
        return 'no-inline-html';
    }

    public function blockKinds(): array
    {
        return ['html-block'];
    }

    public function inlineKinds(): array
    {
        return ['html-inline'];
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        return 'html-block' === $event->kind->name ? $this->check($event->model, $event->range, $context) : [];
    }

    public function inline(InlineEvent $event, RuleContext $context): iterable
    {
        return 'html-inline' === $event->kind ? $this->check($event->model, $event->range, $context) : [];
    }

    /**
     * @return list<LintProblem>
     */
    private function check(DocumentModel $model, SourceRange $range, RuleContext $context): array
    {
        $problems = [];

        foreach (HtmlTags::in($model, $range) as $tag) {
            if (\in_array($tag->name, $this->options->allowedElements, true)) {
                continue;
            }

            $problems[] = new LintProblem(
                $this->id(),
                \sprintf('HTML element <%s> is not allowed.', $tag->name),
                $tag->range,
                severity: $context->config->severityFor($this->id()),
            );
        }

        return $problems;
    }
}
