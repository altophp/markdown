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
use Alto\Markdown\Lint\Options\NoDuplicateHeadingsOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Parser\CaseFold;
use Alto\Markdown\Traversal\BlockEvent;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class NoDuplicateHeadingsRule implements ConfigurableRule, BlockKindFilter
{
    /**
     * @var array<string, true> scope and folded title => seen
     */
    private array $seen = [];

    /**
     * Open headings, outermost first, for siblings-only: each one is the
     * scope of the headings below it.
     *
     * @var list<array{level: int, scope: int}>
     */
    private array $parents = [];

    private int $scopes = 0;

    public function __construct(
        private readonly NoDuplicateHeadingsOptions $options = new NoDuplicateHeadingsOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof NoDuplicateHeadingsOptions ? $options : new NoDuplicateHeadingsOptions());
    }

    public function id(): string
    {
        return 'no-duplicate-headings';
    }

    public function blockKinds(): array
    {
        return ['atx-heading', 'setext-heading'];
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        // Decided before the generator: most events are not for this rule,
        // and a generator per event costs on large documents
        if (!$event->model instanceof ParsedDocumentModel || !$this->isHeading($event)) {
            return [];
        }

        return $this->checkEnterBlock($event, $event->model, $context);
    }

    /**
     * @return \Generator<LintProblem>
     */
    private function checkEnterBlock(BlockEvent $event, ParsedDocumentModel $model, RuleContext $context): \Generator
    {
        $title = trim($model->plainText($event->id->ordinal));
        $key = $this->scope($model->headingLevel($event->id->ordinal)) . "\0" . CaseFold::fold($title);

        if (!isset($this->seen[$key])) {
            $this->seen[$key] = true;

            return;
        }

        yield new LintProblem(
            $this->id(),
            \sprintf('Duplicate heading "%s".', $title),
            $event->range,
            severity: $context->config->severityFor($this->id()),
        );
    }

    /**
     * The scope of a heading: its parent heading with siblings-only, the
     * whole document otherwise. Opens the heading as the scope of the next
     * deeper ones.
     */
    private function scope(int $level): int
    {
        if (!$this->options->siblingsOnly) {
            return 0;
        }

        while ([] !== $this->parents && $this->parents[\count($this->parents) - 1]['level'] >= $level) {
            array_pop($this->parents);
        }

        $scope = [] === $this->parents ? 0 : $this->parents[\count($this->parents) - 1]['scope'];
        $this->parents[] = ['level' => $level, 'scope' => ++$this->scopes];

        return $scope;
    }

    private function isHeading(BlockEvent $event): bool
    {
        return 'atx-heading' === $event->kind->name || 'setext-heading' === $event->kind->name;
    }
}
