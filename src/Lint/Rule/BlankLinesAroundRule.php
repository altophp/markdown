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
use Alto\Markdown\Extension\FrontMatter\FrontMatterExtension;
use Alto\Markdown\Extension\Gfm\GfmExtension;
use Alto\Markdown\Lint\AfterTraversalRule;
use Alto\Markdown\Lint\BlockRule;
use Alto\Markdown\Lint\ConfigurableRule;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\BlankLinesAroundOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Operation\SourcePatch;
use Alto\Markdown\Operation\SourcePatchOperation;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;

/**
 * Two neighbouring blocks of one container must have a line between them
 * when one of them is a checked block. The first and last blocks of a
 * container, and a block right after the front matter, need none. A list
 * nested in another list is part of it and is not checked.
 *
 * Only top-level blocks get a fix: a blank line inside a list item can turn
 * a tight list into a loose one, and one inside a block quote needs its
 * markers.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class BlankLinesAroundRule implements AfterTraversalRule, BlockRule, ConfigurableRule
{
    /**
     * @var list<BlockEvent>
     */
    private array $events = [];

    public function __construct(
        private readonly BlankLinesAroundOptions $options = new BlankLinesAroundOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof BlankLinesAroundOptions ? $options : new BlankLinesAroundOptions());
    }

    public function id(): string
    {
        return 'blank-lines-around';
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        $this->events[] = $event;

        return [];
    }

    public function afterTraversal(DocumentModel $model, RuleContext $context): iterable
    {
        $blocks = new BlockLines($model, $this->events);
        $this->events = [];
        $source = $model->source();
        $lines = $source->lineIndex();

        foreach ($blocks->events as $index => $event) {
            $previous = $blocks->previousSibling($index);

            if (null === $previous
                || FrontMatterExtension::BLOCK_KIND === $blocks->events[$previous]->kind->name
                || $blocks->lastLine($previous) < $blocks->firstLine($index) - 1
            ) {
                continue;
            }

            $label = $this->label($blocks, $index);
            $previousLabel = $this->label($blocks, $previous);

            if (null === $label && null === $previousLabel) {
                continue;
            }

            $line = null !== $label ? $blocks->firstLine($index) : $blocks->lastLine($previous);
            $lineStart = $lines->lineStartOffset($line);
            $lineEnd = $lineStart + strcspn($source->bytes, "\r\n", $lineStart);
            $parent = $blocks->parent($index);
            $offset = $lines->lineStartOffset($blocks->firstLine($index));
            $insertAt = new SourceRange($offset, $offset);
            // After a blank line, four columns of indentation can start a code block.
            $wouldStartCode = 'indented-code' !== $event->kind->name
                && 1 === preg_match('/\G(?: {4}| {0,3}\t)/', $source->bytes, offset: $offset);

            yield new LintProblem(
                $this->id(),
                null !== $label ? $label . ' must be preceded by a blank line.' : $previousLabel . ' must be followed by a blank line.',
                new SourceRange($lineStart, $lineEnd),
                null !== $parent && 'document' === $blocks->events[$parent]->kind->name && !$wouldStartCode
                    ? new SourcePatchOperation(new SourcePatch($insertAt, $source->dominantEol->value, $insertAt, 'insert blank line'))
                    : null,
                severity: $context->config->severityFor($this->id()),
            );
        }
    }

    private function label(BlockLines $blocks, int $index): ?string
    {
        return match ($blocks->events[$index]->kind->name) {
            'atx-heading', 'setext-heading' => $this->options->headings ? 'Heading' : null,
            'list' => $this->options->lists && !$this->isNestedList($blocks, $index) ? 'List' : null,
            'fenced-code' => $this->options->fences ? 'Fenced code block' : null,
            GfmExtension::TABLE_KIND => $this->options->tables ? 'Table' : null,
            default => null,
        };
    }

    /**
     * Lists inside another list are part of it, as for markdownlint MD032.
     */
    private function isNestedList(BlockLines $blocks, int $index): bool
    {
        for ($parent = $blocks->parent($index); null !== $parent; $parent = $blocks->parent($parent)) {
            if ('list' === $blocks->events[$parent]->kind->name) {
                return true;
            }
        }

        return false;
    }
}
