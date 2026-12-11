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
use Alto\Markdown\Lint\Options\FrontMatterTitleMatchesH1Options;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Traversal\BlockEvent;

/**
 * Compares the first non-empty level 1 heading with the front matter title.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class FrontMatterTitleMatchesH1Rule implements BlockKindFilter, ConfigurableRule
{
    private bool $compared = false;

    public function __construct(
        private readonly FrontMatterTitleMatchesH1Options $options = new FrontMatterTitleMatchesH1Options(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof FrontMatterTitleMatchesH1Options ? $options : new FrontMatterTitleMatchesH1Options());
    }

    public function id(): string
    {
        return 'front-matter-title-matches-h1';
    }

    public function blockKinds(): array
    {
        return ['atx-heading', 'setext-heading'];
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        if ($this->compared || !$event->model instanceof ParsedDocumentModel || !Headings::is($event)) {
            return [];
        }

        $ordinal = $event->id->ordinal;
        $heading = trim($event->model->plainText($ordinal));

        if (1 !== $event->model->headingLevel($ordinal) || '' === $heading) {
            return [];
        }

        $this->compared = true;
        $title = FrontMatterSource::of($event->model)?->stringValue($this->options->key, $this->options->frontMatterDecoder);

        if (null === $title || trim($title) === $heading) {
            return [];
        }

        return [new LintProblem(
            $this->id(),
            \sprintf('Level 1 heading "%s" does not match the front matter title "%s".', $heading, trim($title)),
            $event->range,
            severity: $context->config->severityFor($this->id()),
        )];
    }
}
