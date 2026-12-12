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
use Alto\Markdown\DocumentModel;
use Alto\Markdown\Lint\DocumentRule;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Operation\SourcePatch;
use Alto\Markdown\Operation\SourcePatchOperation;
use Alto\Markdown\Source\SourceRange;

/**
 * Decoders disagree on a repeated key: some keep the last value, others
 * reject the block, and TOML forbids it. The fix only removes a later line
 * that repeats the same key with the same one-line value, which every
 * decoder reads the same way without it.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class FrontMatterNoDuplicateKeysRule implements DocumentRule
{
    public function id(): string
    {
        return 'front-matter-no-duplicate-keys';
    }

    public function checkDocument(DocumentModel $model, RuleContext $context): iterable
    {
        $frontMatter = $model instanceof ParsedDocumentModel ? FrontMatterSource::of($model) : null;
        $problems = [];
        $first = [];

        foreach ($frontMatter?->keys() ?? [] as $key) {
            if (!$key->single) {
                continue;
            }

            if (!isset($first[$key->name])) {
                $first[$key->name] = $key;

                continue;
            }

            $problems[] = new LintProblem(
                $this->id(),
                \sprintf('Front matter key "%s" is already defined on line %d.', $key->name, $model->source()->position($first[$key->name]->range->startOffset)->line),
                $key->range,
                $this->fix($model->source()->bytes, $first[$key->name]->range, $key->range),
                severity: $context->config->severityFor($this->id()),
            );
        }

        return $problems;
    }

    /**
     * Removes the line of $repeat when it holds the same one-line value as
     * the line of $first.
     */
    private function fix(string $bytes, SourceRange $first, SourceRange $repeat): ?SourcePatchOperation
    {
        $value = self::oneLineValue($bytes, $first);

        if (null === $value || $value !== self::oneLineValue($bytes, $repeat)) {
            return null;
        }

        $start = self::lineStart($bytes, $repeat->startOffset);
        $end = self::nextLineStart($bytes, $repeat->endOffset);
        $range = new SourceRange($start, $end);

        return new SourcePatchOperation(new SourcePatch($range, '', $range, 'remove repeated front matter key'));
    }

    /**
     * The value after the key, comment and spaces removed, or null when it
     * is empty, a block scalar, continued on the next lines, or the key is a
     * TOML table header.
     */
    private static function oneLineValue(string $bytes, SourceRange $key): ?string
    {
        // A TOML table header owns the lines below it.
        if ('[' === ltrim(substr($bytes, self::lineStart($bytes, $key->startOffset), 1), " \t")) {
            return null;
        }

        $next = self::nextLineStart($bytes, $key->endOffset);
        $line = rtrim(substr($bytes, $key->endOffset, $next - $key->endOffset), "\r\n");
        $value = trim((string) preg_replace('/(?:^|[ \t])#.*$/', '', ltrim(ltrim($line, " \t"), ':=')));

        if ('' === $value || str_starts_with($value, '|') || str_starts_with($value, '>')) {
            return null;
        }

        $following = $bytes[$next] ?? '';

        return ' ' === $following || "\t" === $following || str_starts_with(substr($bytes, $next, 2), '- ') ? null : $value;
    }

    private static function lineStart(string $bytes, int $offset): int
    {
        while ($offset > 0 && "\n" !== $bytes[$offset - 1] && "\r" !== $bytes[$offset - 1]) {
            --$offset;
        }

        return $offset;
    }

    private static function nextLineStart(string $bytes, int $offset): int
    {
        $length = \strlen($bytes);
        $offset += strcspn($bytes, "\r\n", $offset);

        if ($offset < $length && "\r" === $bytes[$offset]) {
            ++$offset;
        }

        if ($offset < $length && "\n" === $bytes[$offset]) {
            ++$offset;
        }

        return $offset;
    }
}
