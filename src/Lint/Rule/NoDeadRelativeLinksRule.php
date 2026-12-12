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
use Alto\Markdown\Lint\Options\NoDeadRelativeLinksOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * Reports nothing without a link context: the document has no place on
 * disk to resolve links from.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoDeadRelativeLinksRule implements BlockKindFilter, ConfigurableRule, InlineKindFilter
{
    public function __construct(
        private NoDeadRelativeLinksOptions $options = new NoDeadRelativeLinksOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof NoDeadRelativeLinksOptions ? $options : new NoDeadRelativeLinksOptions());
    }

    public function id(): string
    {
        return 'no-dead-relative-links';
    }

    public function blockKinds(): array
    {
        return $this->options->html ? ['html-block'] : [];
    }

    public function inlineKinds(): array
    {
        return $this->options->html ? ['link', 'html-inline'] : ['link'];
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

        if ('link' !== $event->kind || null === $context->links || !$event->model instanceof ParsedDocumentModel) {
            return [];
        }

        [$destination] = $event->model->inlinePayloadParts($event->blockId->ordinal, $event->id->inlineOrdinal);
        $problem = $this->check($destination, $event->range, $context);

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

        foreach (HtmlTags::urls($model, $range, ['a' => 'href']) as [$url, $tagRange]) {
            $problem = $this->check($url, $tagRange, $context);

            if (null !== $problem) {
                $problems[] = $problem;
            }
        }

        return $problems;
    }

    private function check(string $destination, SourceRange $range, RuleContext $context): ?LintProblem
    {
        $links = $context->links;
        $link = RelativeLink::parse($destination);

        if (null === $links || null === $link || $link->matchesAny($this->options->ignore)) {
            return null;
        }

        $target = $link->resolve($links, $this->options->root);

        if (null === $target) {
            return null;
        }

        $kind = $links->resolver->kind($target, $this->options->caseSensitive);

        if (LinkTargetKind::File === $kind && $link->namesDirectory()) {
            return new LintProblem(
                $this->id(),
                \sprintf('Link target "%s" is a file, not a directory.', $link->path),
                $range,
                severity: $context->config->severityFor($this->id()),
            );
        }

        if (LinkTargetKind::File === $kind || (LinkTargetKind::Directory === $kind && $this->options->allowDirectories)) {
            return null;
        }

        if (LinkTargetKind::Missing === $kind && !$link->namesDirectory()) {
            foreach ($this->options->extensions as $extension) {
                if (LinkTargetKind::File === $links->resolver->kind($target . '.' . $extension, $this->options->caseSensitive)) {
                    return null;
                }
            }
        }

        return new LintProblem(
            $this->id(),
            LinkTargetKind::Directory === $kind
                ? \sprintf('Link target "%s" is a directory.', $link->path)
                : \sprintf('Link target "%s" does not exist.', $link->path),
            $range,
            severity: $context->config->severityFor($this->id()),
        );
    }
}
