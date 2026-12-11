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
use Alto\Markdown\Lint\AfterTraversalRule;
use Alto\Markdown\Lint\BlockRule;
use Alto\Markdown\Lint\ConfigurableRule;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\NoMultipleBlankLinesOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Operation\SourcePatch;
use Alto\Markdown\Operation\SourcePatchOperation;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;

/**
 * Blank lines inside code blocks, HTML blocks and extension blocks, such
 * as front matter, are content and are never counted. Blank lines at the
 * end of the document are left to final-newline.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class NoMultipleBlankLinesRule implements AfterTraversalRule, BlockRule, ConfigurableRule
{
    /**
     * @var list<BlockEvent>
     */
    private array $events = [];

    public function __construct(
        private readonly NoMultipleBlankLinesOptions $options = new NoMultipleBlankLinesOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof NoMultipleBlankLinesOptions ? $options : new NoMultipleBlankLinesOptions());
    }

    public function id(): string
    {
        return 'no-multiple-blank-lines';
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
        $verbatim = $blocks->linesOf(static fn(BlockEvent $event): bool => \in_array($event->kind->name, ['fenced-code', 'indented-code', 'html-block'], true)
            || str_contains($event->kind->name, ':'));
        $bytes = $model->source()->bytes;
        $lines = $model->source()->lineIndex();
        $count = $lines->lineCount();
        $max = $this->options->max;
        $run = [];

        for ($line = 1; $line <= $count; ++$line) {
            $start = $lines->lineStartOffset($line);
            $end = $line < $count ? $lines->lineStartOffset($line + 1) : \strlen($bytes);

            if (!isset($verbatim[$line]) && '' === trim(substr($bytes, $start, $end - $start), " \t\r\n")) {
                $run[] = $start;

                continue;
            }

            if (\count($run) > $max) {
                $range = new SourceRange($run[$max], $start);

                yield new LintProblem(
                    $this->id(),
                    \sprintf('Expected at most %d consecutive blank %s, found %d.', $max, 1 === $max ? 'line' : 'lines', \count($run)),
                    $range,
                    new SourcePatchOperation(new SourcePatch($range, '', $range, 'remove extra blank lines')),
                    severity: $context->config->severityFor($this->id()),
                );
            }

            $run = [];
        }
    }
}
