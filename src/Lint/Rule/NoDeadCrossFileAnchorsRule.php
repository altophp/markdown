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
use Alto\Markdown\Lint\Link\AnchorCheck;
use Alto\Markdown\Lint\Link\DeferringLinkTargetResolver;
use Alto\Markdown\Lint\Link\LinkTargetKind;
use Alto\Markdown\Lint\Link\LinkTargetResolver;
use Alto\Markdown\Lint\Link\RelativeLink;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\NoDeadCrossFileAnchorsOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * Checks "other.md#section" against the anchors of other.md. A missing
 * file is left to no-dead-relative-links, a file that is not Markdown is
 * skipped, and so is a link with a query, which asks for another view of
 * the file ("?plain=1#L10" on GitHub). Reports nothing without a link
 * context.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoDeadCrossFileAnchorsRule implements BlockKindFilter, ConfigurableRule, InlineKindFilter
{
    private const array MARKDOWN = ['md', 'markdown'];

    public function __construct(
        private NoDeadCrossFileAnchorsOptions $options = new NoDeadCrossFileAnchorsOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof NoDeadCrossFileAnchorsOptions ? $options : new NoDeadCrossFileAnchorsOptions());
    }

    public function id(): string
    {
        return 'no-dead-cross-file-anchors';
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
        $fragment = $link?->fragment;

        if (null === $links || null === $link || null === $fragment || '' === $fragment || null !== $link->query || $link->namesDirectory() || $this->allows($fragment)) {
            return null;
        }

        $target = $link->resolve($links, $this->options->root);
        $target = null === $target ? null : $this->markdownFile($links->resolver, $target);

        if (null === $target) {
            return null;
        }

        $check = new AnchorCheck(
            $target,
            $fragment,
            $this->options->htmlAnchors,
            $this->options->ignoreCase,
            new LintProblem(
                $this->id(),
                \sprintf(
                    'Link target "%s#%s" does not match any %s in that file.',
                    $link->path,
                    $fragment,
                    $this->options->htmlAnchors ? 'heading or HTML anchor' : 'heading',
                ),
                $range,
                severity: $context->config->severityFor($this->id()),
            ),
            $links->documentPath,
        );

        if ($links->resolver instanceof DeferringLinkTargetResolver && $links->resolver->defer($check)) {
            return null;
        }

        return $check->problemFor($links->resolver->anchors($target));
    }

    /**
     * The Markdown file the target names, its extension omitted or not.
     */
    private function markdownFile(LinkTargetResolver $resolver, string $target): ?string
    {
        $candidates = [$target];

        foreach (self::MARKDOWN as $extension) {
            $candidates[] = $target . '.' . $extension;
        }

        foreach ($candidates as $candidate) {
            if (\in_array(strtolower(pathinfo($candidate, \PATHINFO_EXTENSION)), self::MARKDOWN, true)
                && LinkTargetKind::File === $resolver->kind($candidate, false)
            ) {
                return $candidate;
            }
        }

        return null;
    }

    private function allows(string $fragment): bool
    {
        $key = $this->options->ignoreCase ? mb_strtolower($fragment, 'UTF-8') : $fragment;

        foreach ($this->options->allow as $allowed) {
            if (($this->options->ignoreCase ? mb_strtolower($allowed, 'UTF-8') : $allowed) === $key) {
                return true;
            }
        }

        return false;
    }
}
