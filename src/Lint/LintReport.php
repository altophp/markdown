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

namespace Alto\Markdown\Lint;

use Alto\Markdown\Exception\InvalidMarkdownOperationException;
use Alto\Markdown\Source\SourceDocument;

/**
 * Problems found in one document, sorted by offset then rule id.
 *
 * toArray() gives a stable, versioned structure for frontends (CLI reporters,
 * editor integrations). It holds no file path: a frontend adds its own.
 *
 * @implements \IteratorAggregate<int, LintProblem>
 *
 * @phpstan-type SerializedLintProblem array{
 *     line: int,
 *     column: int,
 *     endLine: int,
 *     endColumn: int,
 *     severity: 'error'|'warning',
 *     ruleId: string,
 *     message: string,
 *     fixable: bool
 * }
 * @phpstan-type SerializedLintReport array{
 *     version: int,
 *     problems: list<SerializedLintProblem>,
 *     summary: array{problems: int, errors: int, warnings: int, fixable: int}
 * }
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class LintReport implements \Countable, \IteratorAggregate
{
    /**
     * Version of the toArray() structure. It changes only when a key is
     * removed or changes meaning; new keys may be added within a version.
     */
    public const int FORMAT_VERSION = 1;

    /**
     * @var list<LintProblem>
     */
    public array $problems;

    /**
     * @param list<LintProblem> $problems
     * @param SourceDocument|null $source the linted source, which maps problem
     *                                    ranges to lines and columns
     */
    public function __construct(
        array $problems,
        public ?SourceDocument $source = null,
    ) {
        usort(
            $problems,
            static fn(LintProblem $left, LintProblem $right): int => [
                $left->range->startOffset,
                $left->ruleId,
            ] <=> [
                $right->range->startOffset,
                $right->ruleId,
            ],
        );

        $this->problems = $problems;
    }

    public function isClean(): bool
    {
        return [] === $this->problems;
    }

    public function hasErrors(): bool
    {
        foreach ($this->problems as $problem) {
            if (LintSeverity::Error === $problem->severity) {
                return true;
            }
        }

        return false;
    }

    /**
     * The report as plain data: problems with 1-based lines and code point
     * columns (end exclusive), and counts.
     *
     * @param SourceDocument|null $source the linted source; defaults to the
     *                                    source the linter attached
     *
     * @return SerializedLintReport
     *
     * @throws InvalidMarkdownOperationException when no source is known
     */
    public function toArray(?SourceDocument $source = null): array
    {
        $source ??= $this->source ?? throw new InvalidMarkdownOperationException(
            'A lint report built without its source needs one to compute positions: pass it to toArray().',
        );
        $problems = [];
        $errors = 0;
        $fixable = 0;

        foreach ($this->problems as $problem) {
            $span = $source->span($problem->range);
            $isError = LintSeverity::Error === $problem->severity;
            $isFixable = null !== $problem->fix;
            $errors += $isError ? 1 : 0;
            $fixable += $isFixable ? 1 : 0;

            $problems[] = [
                'line' => $span->start->line,
                'column' => $span->start->column,
                'endLine' => $span->end->line,
                'endColumn' => $span->end->column,
                'severity' => $isError ? 'error' : 'warning',
                'ruleId' => $problem->ruleId,
                'message' => $problem->message,
                'fixable' => $isFixable,
            ];
        }

        return [
            'version' => self::FORMAT_VERSION,
            'problems' => $problems,
            'summary' => [
                'problems' => \count($problems),
                'errors' => $errors,
                'warnings' => \count($problems) - $errors,
                'fixable' => $fixable,
            ],
        ];
    }

    public function count(): int
    {
        return \count($this->problems);
    }

    public function getIterator(): \Traversable
    {
        yield from $this->problems;
    }
}
