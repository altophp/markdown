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
use Alto\Markdown\Lint\BlockKindFilter;
use Alto\Markdown\Lint\ConfigurableRule;
use Alto\Markdown\Lint\Html\HtmlTags;
use Alto\Markdown\Lint\InlineKindFilter;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\RequireImageAltOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class RequireImageAltRule implements BlockKindFilter, ConfigurableRule, InlineKindFilter
{
    public function __construct(
        private RequireImageAltOptions $options = new RequireImageAltOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof RequireImageAltOptions ? $options : new RequireImageAltOptions());
    }

    public function id(): string
    {
        return 'require-image-alt';
    }

    public function blockKinds(): array
    {
        return $this->options->html ? ['html-block'] : [];
    }

    public function inlineKinds(): array
    {
        return $this->options->html ? ['image', 'html-inline'] : ['image'];
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        return 'html-block' === $event->kind->name ? $this->checkHtml($event->model, $event->range, $context) : [];
    }

    public function inline(InlineEvent $event, RuleContext $context): iterable
    {
        if ('html-inline' === $event->kind) {
            return $this->checkHtml($event->model, $event->range, $context);
        }

        if ('image' !== $event->kind || !$event->model instanceof ParsedDocumentModel) {
            return [];
        }

        $text = $event->model->inlinePlainText($event->blockId->ordinal, $event->id->inlineOrdinal);

        if ('' !== trim($text)) {
            return [];
        }

        return [$this->problem($event->range, $context)];
    }

    /**
     * @return list<LintProblem>
     */
    private function checkHtml(DocumentModel $model, SourceRange $range, RuleContext $context): array
    {
        if (!$this->options->html) {
            return [];
        }

        $problems = [];

        foreach (HtmlTags::in($model, $range) as $tag) {
            if ('img' === $tag->name
                && '' === trim($tag->attribute('alt') ?? '')
                && 'true' !== strtolower(trim($tag->attribute('aria-hidden') ?? ''))
            ) {
                $problems[] = $this->problem($tag->range, $context);
            }
        }

        return $problems;
    }

    private function problem(SourceRange $range, RuleContext $context): LintProblem
    {
        return new LintProblem(
            $this->id(),
            'Image must have alternative text.',
            $range,
            severity: $context->config->severityFor($this->id()),
        );
    }
}
