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
use Alto\Markdown\Lint\ConfigurableRule;
use Alto\Markdown\Lint\InlineRule;
use Alto\Markdown\Lint\Link\LinkTargetKind;
use Alto\Markdown\Lint\Link\RelativeLink;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\NoDeadRelativeLinksOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * Reports nothing without a link context: the document has no place on
 * disk to resolve links from.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoDeadRelativeLinksRule implements ConfigurableRule, InlineRule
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

    public function inline(InlineEvent $event, RuleContext $context): iterable
    {
        $links = $context->links;

        if ('link' !== $event->kind || null === $links || !$event->model instanceof ParsedDocumentModel) {
            return [];
        }

        [$destination] = $event->model->inlinePayloadParts($event->blockId->ordinal, $event->id->inlineOrdinal);
        $link = RelativeLink::parse($destination);

        if (null === $link || $link->matchesAny($this->options->ignore)) {
            return [];
        }

        $target = $link->resolve($links, $this->options->root);

        if (null === $target) {
            return [];
        }

        $kind = $links->resolver->kind($target, $this->options->caseSensitive);

        if (LinkTargetKind::File === $kind || (LinkTargetKind::Directory === $kind && $this->options->allowDirectories)) {
            return [];
        }

        if (LinkTargetKind::Missing === $kind) {
            foreach ($this->options->extensions as $extension) {
                if (LinkTargetKind::File === $links->resolver->kind($target . '.' . $extension, $this->options->caseSensitive)) {
                    return [];
                }
            }
        }

        return [new LintProblem(
            $this->id(),
            LinkTargetKind::Directory === $kind
                ? \sprintf('Link target "%s" is a directory.', $link->path)
                : \sprintf('Link target "%s" does not exist.', $link->path),
            $event->range,
            severity: $context->config->severityFor($this->id()),
        )];
    }
}
