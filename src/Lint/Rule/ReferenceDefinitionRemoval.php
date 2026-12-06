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
use Alto\Markdown\Operation\SourcePatch;
use Alto\Markdown\Operation\SourcePatchOperation;
use Alto\Markdown\Parser\ParseTape;
use Alto\Markdown\Source\SourceRange;

/**
 * Safe removal of a link reference definition, shared by the rules that
 * remove one: only a top-level definition is removed, and only when the
 * lines around it parse the same without it.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class ReferenceDefinitionRemoval
{
    /**
     * @var array<int, array{?string, bool}>
     */
    private array $siblings;

    public function __construct(
        private ParsedDocumentModel $model,
    ) {
        $this->siblings = self::topLevelSiblings($model, $model->coreNodeKind('link-reference-definition')->name);
    }

    /**
     * The fix removing the definition at $ordinal, or null when it is not
     * safe.
     */
    public function fix(int $ordinal, SourceRange $range, string $description): ?SourcePatchOperation
    {
        $sibling = $this->siblings[$ordinal] ?? null;
        $removal = null === $sibling ? null : self::removalRange($this->model->source()->bytes, $range, ...$sibling);

        return null === $removal ? null : new SourcePatchOperation(new SourcePatch($removal, '', $removal, $description));
    }

    /**
     * For each top-level definition: the kind of the closest block before it
     * that is not a definition, and whether the block after it is a
     * definition. Definitions nested in a container are never removed.
     *
     * @return array<int, array{?string, bool}>
     */
    private static function topLevelSiblings(ParsedDocumentModel $model, string $definitionKind): array
    {
        $kinds = [];
        $child = $model->firstChildOrdinal($model->rootNodeId()->ordinal);

        while (ParseTape::NONE !== $child) {
            $kinds[$child] = $model->nodeKind($model->currentNodeId($child))->name;
            $child = $model->nextSiblingOrdinal($child);
        }

        $siblings = [];
        $previous = null;
        $ordinals = array_keys($kinds);

        foreach ($ordinals as $index => $ordinal) {
            if ($definitionKind !== $kinds[$ordinal]) {
                $previous = $kinds[$ordinal];

                continue;
            }

            $next = $ordinals[$index + 1] ?? null;
            $siblings[$ordinal] = [$previous, null !== $next && $definitionKind === $kinds[$next]];
        }

        return $siblings;
    }

    /**
     * The lines of the definition, plus a blank line so that no extra blank
     * line is left behind, or null when removing the lines could change how
     * the rest of the document parses:
     *
     * - the next line must be blank, the end of the document, or another
     *   definition: other text continued the paragraph the definition
     *   started, and could start a different block once alone ("2. item",
     *   "<custom>", an indented line);
     * - the next content must not be indented, and must not follow a list or
     *   an indented code block, which would absorb it once the definition no
     *   longer separates them.
     */
    private static function removalRange(string $bytes, SourceRange $range, ?string $previousKind, bool $nextIsDefinition): ?SourceRange
    {
        $length = \strlen($bytes);
        $start = self::lineStart($bytes, $range->startOffset);
        // The range may or may not include the line ending of its last line.
        $end = $range->endOffset > $range->startOffset && str_contains("\r\n", $bytes[$range->endOffset - 1])
            ? $range->endOffset
            : self::nextLineStart($bytes, $range->endOffset);
        $nextIsBlank = $end < $length && self::isBlank($bytes, $end);

        if ($end < $length && !$nextIsBlank && !$nextIsDefinition) {
            return null;
        }

        $content = $end;

        while ($content < $length && self::isBlank($bytes, $content)) {
            $content = self::nextLineStart($bytes, $content);
        }

        if ($content < $length && (' ' === $bytes[$content] || "\t" === $bytes[$content]
            || ($content > $end && \in_array($previousKind, ['list', 'indented-code'], true)))
        ) {
            return null;
        }

        if ($end >= $length) {
            // Last lines of the document: drop the blank lines before them.
            while ($start > 0 && self::isBlank($bytes, self::lineStart($bytes, $start - 1))) {
                $start = self::lineStart($bytes, $start - 1);
            }
        } elseif ($nextIsBlank && (0 === $start || self::isBlank($bytes, self::lineStart($bytes, $start - 1)))) {
            $end = self::nextLineStart($bytes, $end);
        }

        return new SourceRange($start, $end);
    }

    private static function isBlank(string $bytes, int $lineStart): bool
    {
        return '' === trim(substr($bytes, $lineStart, self::lineEnd($bytes, $lineStart) - $lineStart), " \t");
    }

    /**
     * Start of the line that contains the byte at $offset.
     */
    private static function lineStart(string $bytes, int $offset): int
    {
        while ($offset > 0 && "\n" !== $bytes[$offset - 1] && !("\r" === $bytes[$offset - 1] && "\n" !== $bytes[$offset])) {
            --$offset;
        }

        return $offset;
    }

    private static function lineEnd(string $bytes, int $offset): int
    {
        return $offset + strcspn($bytes, "\r\n", $offset);
    }

    private static function nextLineStart(string $bytes, int $offset): int
    {
        $offset = self::lineEnd($bytes, $offset);

        if ("\r" === ($bytes[$offset] ?? '')) {
            ++$offset;
        }

        if ("\n" === ($bytes[$offset] ?? '')) {
            ++$offset;
        }

        return $offset;
    }
}
