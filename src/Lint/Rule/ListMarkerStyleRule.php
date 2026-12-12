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

use Alto\Markdown\DocumentModel;
use Alto\Markdown\Formatter\Pass\BulletMarkerFormattingPass;
use Alto\Markdown\Lint\AfterTraversalRule;
use Alto\Markdown\Lint\BlockKindFilter;
use Alto\Markdown\Lint\ConfigurableRule;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\ListMarkerStyleOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Operation\Operation;
use Alto\Markdown\Operation\SourcePatch;
use Alto\Markdown\Render\MarkdownStyle;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;

/**
 * The fix is the one of the bullet marker formatting pass: a marker keeps
 * its byte when the change would merge two adjacent lists or turn a line
 * into a thematic break.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class ListMarkerStyleRule implements AfterTraversalRule, BlockKindFilter, ConfigurableRule
{
    /**
     * Offsets of the bullet markers, in document order.
     *
     * @var list<int>
     */
    private array $markers = [];

    public function __construct(
        private readonly ListMarkerStyleOptions $options = new ListMarkerStyleOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof ListMarkerStyleOptions ? $options : new ListMarkerStyleOptions());
    }

    public function id(): string
    {
        return 'list-marker-style';
    }

    public function blockKinds(): array
    {
        return ['list-item'];
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        if ('list-item' === $event->kind->name) {
            $marker = ListMarker::bulletOffset($event->model->source()->bytes, $event->range->startOffset);

            if (null !== $marker) {
                $this->markers[] = $marker;
            }
        }

        return [];
    }

    public function afterTraversal(DocumentModel $model, RuleContext $context): iterable
    {
        $markers = $this->markers;
        $this->markers = [];

        if ([] === $markers) {
            return;
        }

        $bytes = $model->source()->bytes;
        $expected = ListMarkerStyleOptions::MARKERS[$this->options->style] ?? $bytes[$markers[0]];
        $fixes = $this->fixes($model, $expected);

        foreach ($markers as $offset) {
            if ($expected === $bytes[$offset]) {
                continue;
            }

            // In consistent mode, a marker the fix keeps is deliberate: it
            // separates two adjacent lists or avoids a thematic break.
            if ('consistent' === $this->options->style && !isset($fixes[$offset])) {
                continue;
            }

            yield new LintProblem(
                $this->id(),
                \sprintf('List marker must be "%s", not "%s".', $expected, $bytes[$offset]),
                new SourceRange($offset, $offset + 1),
                $fixes[$offset] ?? null,
                severity: $context->config->severityFor($this->id()),
            );
        }
    }

    /**
     * @return array<int, Operation> the fix of each marker, by offset
     */
    private function fixes(DocumentModel $model, string $marker): array
    {
        $fixes = [];

        foreach (new BulletMarkerFormattingPass()->format($model, new MarkdownStyle(bulletMarker: $marker))->operations as $operation) {
            $patch = $operation->toPatch($model);

            if ($patch instanceof SourcePatch) {
                $fixes[$patch->range->startOffset] = $operation;
            }
        }

        return $fixes;
    }
}
