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
use Alto\Markdown\Lint\Link\LinkTargetKind;
use Alto\Markdown\Lint\Link\RelativeLink;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\NoMissingImagesOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * Reports nothing without a link context, like no-dead-relative-links.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoMissingImagesRule implements BlockKindFilter, ConfigurableRule, InlineKindFilter
{
    public function __construct(
        private NoMissingImagesOptions $options = new NoMissingImagesOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof NoMissingImagesOptions ? $options : new NoMissingImagesOptions());
    }

    public function id(): string
    {
        return 'no-missing-images';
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

        if ('image' !== $event->kind || null === $context->links || !$event->model instanceof ParsedDocumentModel) {
            return [];
        }

        [$source] = $event->model->inlinePayloadParts($event->blockId->ordinal, $event->id->inlineOrdinal);
        $problem = $this->check($source, $event->range, $context);

        return null === $problem ? [] : [$problem];
    }

    /**
     * @return list<LintProblem>
     */
    private function checkHtml(DocumentModel $model, SourceRange $range, RuleContext $context): array
    {
        if (!$this->options->html || null === $context->links) {
            return [];
        }

        $problems = [];

        foreach (HtmlTags::urls($model, $range, ['img' => 'src', 'source' => 'src']) as [$url, $tagRange]) {
            $problem = $this->check($url, $tagRange, $context);

            if (null !== $problem) {
                $problems[] = $problem;
            }
        }

        return $problems;
    }

    private function check(string $source, SourceRange $range, RuleContext $context): ?LintProblem
    {
        $links = $context->links;
        $image = RelativeLink::parse($source);

        if (null === $links || null === $image || $image->matchesAny($this->options->ignore)) {
            return null;
        }

        $target = $image->resolve($links, $this->options->root);

        if (null === $target || (!$image->namesDirectory() && LinkTargetKind::File === $links->resolver->kind($target, $this->options->caseSensitive))) {
            return null;
        }

        return new LintProblem(
            $this->id(),
            \sprintf('Image "%s" does not exist.', $image->path),
            $range,
            severity: $context->config->severityFor($this->id()),
        );
    }
}
