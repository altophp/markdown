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

namespace Alto\Markdown\Lint\Engine;

use Alto\Markdown\Extension\Lint\LintBlock;
use Alto\Markdown\Extension\Lint\LintInline;
use Alto\Markdown\Lint\BlockKindFilter;
use Alto\Markdown\Lint\BlockRule;
use Alto\Markdown\Lint\InlineKindFilter;
use Alto\Markdown\Lint\InlineRule;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Traversal\BlockEvent;
use Alto\Markdown\Traversal\InlineEvent;
use Alto\Markdown\Traversal\TraversalVisitor;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class RuleEngineVisitor implements TraversalVisitor
{
    /**
     * @var list<LintProblem>
     */
    private array $problems = [];

    /**
     * @var list<LintBlock>
     */
    private array $blocks = [];

    /**
     * @var list<LintInline>
     */
    private array $inlines = [];

    /**
     * @param list<BlockRule>  $blockRules
     * @param list<InlineRule> $inlineRules
     */
    public function __construct(
        private readonly array $blockRules,
        private readonly array $inlineRules,
        private readonly RuleContext $context,
        private readonly bool $capturePublicContext = false,
    ) {}

    /**
     * Rules by block kind, built on first sight of each kind.
     *
     * @var array<string, list<BlockRule>>
     */
    private array $blockRulesByKind = [];

    /**
     * Rules by inline kind, built on first sight of each kind.
     *
     * @var array<string, list<InlineRule>>
     */
    private array $inlineRulesByKind = [];

    public function enterBlock(BlockEvent $event): void
    {
        if ($this->capturePublicContext) {
            $this->blocks[] = new LintBlock($event->kind->name, $event->range, $event->depth);
        }

        // Called for every rule and every node: most calls find nothing, so
        // skip the spread call for an empty result
        $kind = $event->kind->name;

        foreach ($this->blockRulesByKind[$kind] ??= $this->blockRulesFor($kind) as $rule) {
            $found = $rule->enterBlock($event, $this->context);

            if ([] === $found) {
                continue;
            }

            foreach ($found as $problem) {
                $this->problems[] = $problem;
            }
        }
    }

    public function leaveBlock(BlockEvent $event): void {}

    public function inline(InlineEvent $event): void
    {
        if ($this->capturePublicContext) {
            $this->inlines[] = new LintInline($event->kind, $event->range);
        }

        // Called for every rule and every node: most calls find nothing, so
        // skip the spread call for an empty result
        foreach ($this->inlineRulesByKind[$event->kind] ??= $this->inlineRulesFor($event->kind) as $rule) {
            $found = $rule->inline($event, $this->context);

            if ([] === $found) {
                continue;
            }

            foreach ($found as $problem) {
                $this->problems[] = $problem;
            }
        }
    }

    /**
     * @return list<BlockRule>
     */
    private function blockRulesFor(string $kind): array
    {
        return array_values(array_filter(
            $this->blockRules,
            static fn(BlockRule $rule): bool => !$rule instanceof BlockKindFilter || \in_array($kind, $rule->blockKinds(), true),
        ));
    }

    /**
     * @return list<InlineRule>
     */
    private function inlineRulesFor(string $kind): array
    {
        return array_values(array_filter(
            $this->inlineRules,
            static fn(InlineRule $rule): bool => !$rule instanceof InlineKindFilter || \in_array($kind, $rule->inlineKinds(), true),
        ));
    }

    /**
     * @return list<LintProblem>
     */
    public function problems(): array
    {
        return $this->problems;
    }

    /**
     * @return list<LintBlock>
     */
    public function blocks(): array
    {
        return $this->blocks;
    }

    /**
     * @return list<LintInline>
     */
    public function inlines(): array
    {
        return $this->inlines;
    }
}
