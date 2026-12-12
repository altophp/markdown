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
use Alto\Markdown\Lint\AfterTraversalRule;
use Alto\Markdown\Lint\BlockKindFilter;
use Alto\Markdown\Lint\ConfigurableRule;
use Alto\Markdown\Lint\Html\HtmlTags;
use Alto\Markdown\Lint\InlineKindFilter;
use Alto\Markdown\Lint\Link\HtmlAnchors;
use Alto\Markdown\Lint\Link\RelativeLink;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\NoDeadAnchorOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * Links are checked after the traversal, once every HTML anchor of the
 * document, before or after the link, is known.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class NoDeadAnchorRule implements AfterTraversalRule, BlockKindFilter, ConfigurableRule, InlineKindFilter
{
    /**
     * @var list<array{string, SourceRange}>
     */
    private array $links = [];

    /**
     * @var array<string, true>
     */
    private array $htmlAnchors = [];

    public function __construct(
        private readonly NoDeadAnchorOptions $options = new NoDeadAnchorOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof NoDeadAnchorOptions ? $options : new NoDeadAnchorOptions());
    }

    public function id(): string
    {
        return 'no-dead-anchor';
    }

    public function blockKinds(): array
    {
        return $this->options->htmlAnchors || $this->options->html ? ['html-block'] : [];
    }

    public function inlineKinds(): array
    {
        return $this->options->htmlAnchors || $this->options->html ? ['link', 'html-inline'] : ['link'];
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        if ('html-block' === $event->kind->name) {
            $this->collectHtml($event->model, $event->range);
        }

        return [];
    }

    public function inline(InlineEvent $event, RuleContext $context): iterable
    {
        if ('html-inline' === $event->kind) {
            $this->collectHtml($event->model, $event->range);

            return [];
        }

        if ('link' !== $event->kind || !$event->model instanceof ParsedDocumentModel) {
            return [];
        }

        [$destination] = $event->model->inlinePayloadParts($event->blockId->ordinal, $event->id->inlineOrdinal);

        $this->collectLink($destination, $event->range);

        return [];
    }

    public function afterTraversal(DocumentModel $model, RuleContext $context): iterable
    {
        $links = $this->links;
        $htmlAnchors = $this->htmlAnchors;
        $this->links = [];
        $this->htmlAnchors = [];

        if (!$model instanceof ParsedDocumentModel) {
            return;
        }

        $allowed = [];

        foreach ($this->options->allow as $fragment) {
            $allowed[$this->key($fragment)] = true;
        }

        foreach ($links as [$anchor, $range]) {
            $key = $this->key($anchor);

            if ('' === $anchor || isset($allowed[$key]) || isset($htmlAnchors[$key]) || $model->hasAnchor($key)) {
                continue;
            }

            yield new LintProblem(
                $this->id(),
                \sprintf(
                    'Link target "#%s" does not match any %s.',
                    $anchor,
                    $this->options->htmlAnchors ? 'heading or HTML anchor' : 'document heading',
                ),
                $range,
                severity: $context->config->severityFor($this->id()),
            );
        }
    }

    private function collectLink(string $destination, SourceRange $range): void
    {
        if (str_starts_with($destination, '#')) {
            $fragment = rawurldecode(substr($destination, 1));

            if (!RelativeLink::hasPlaceholder($fragment)) {
                $this->links[] = [$fragment, $range];
            }
        }
    }

    /**
     * Collect the anchors that the HTML declares and the fragments that it
     * links to.
     */
    private function collectHtml(DocumentModel $model, SourceRange $range): void
    {
        if ($this->options->htmlAnchors) {
            foreach (HtmlAnchors::collect($this->source($model, $range)) as $anchor) {
                $this->htmlAnchors[$this->key($anchor)] = true;
            }
        }

        if ($this->options->html) {
            foreach (HtmlTags::urls($model, $range, ['a' => 'href']) as [$url, $tagRange]) {
                $this->collectLink($url, $tagRange);
            }
        }
    }

    /**
     * Heading anchors are lowercase, so a lowercased key finds them too.
     */
    private function key(string $fragment): string
    {
        return $this->options->ignoreCase ? mb_strtolower($fragment, 'UTF-8') : $fragment;
    }

    private function source(DocumentModel $model, SourceRange $range): string
    {
        return substr($model->source()->bytes, $range->startOffset, $range->endOffset - $range->startOffset);
    }
}
