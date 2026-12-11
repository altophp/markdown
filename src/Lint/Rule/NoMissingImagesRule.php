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
use Alto\Markdown\Lint\Options\NoMissingImagesOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * Reports nothing without a link context, like no-dead-relative-links.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoMissingImagesRule implements ConfigurableRule, InlineRule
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

    public function inline(InlineEvent $event, RuleContext $context): iterable
    {
        $links = $context->links;

        if ('image' !== $event->kind || null === $links || !$event->model instanceof ParsedDocumentModel) {
            return [];
        }

        [$source] = $event->model->inlinePayloadParts($event->blockId->ordinal, $event->id->inlineOrdinal);
        $image = RelativeLink::parse($source);

        if (null === $image || $image->matchesAny($this->options->ignore)) {
            return [];
        }

        $target = $image->resolve($links, $this->options->root);

        if (null === $target || LinkTargetKind::File === $links->resolver->kind($target, $this->options->caseSensitive)) {
            return [];
        }

        return [new LintProblem(
            $this->id(),
            \sprintf('Image "%s" does not exist.', $image->path),
            $event->range,
            severity: $context->config->severityFor($this->id()),
        )];
    }
}
