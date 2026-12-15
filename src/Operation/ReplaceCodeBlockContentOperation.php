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

namespace Alto\Markdown\Operation;

use Alto\Markdown\Document\ParsedDocumentModel;
use Alto\Markdown\DocumentModel;
use Alto\Markdown\Exception\UnsupportedDocumentModelException;
use Alto\Markdown\Node\Id\NodeId;
use Alto\Markdown\Source\SourceRange;

/**
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class ReplaceCodeBlockContentOperation implements Operation
{
    public function __construct(
        private NodeId $target,
        private ?string $language,
        private string $code,
        private SourceRange $range,
    ) {}

    public function describe(): string
    {
        return 'replace code block content';
    }

    public function apply(DocumentModel $model): void
    {
        // Parsed code reads with LF line endings, whatever the file uses.
        $this->parsed($model)->setCodeBlock($this->target, $this->language, str_replace(["\r\n", "\r"], "\n", $this->code));
    }

    public function toPatch(DocumentModel $model): SourcePatch
    {
        $bytes = $model->source()->bytes;
        $eol = $model->source()->dominantEol->value;
        $fenced = $this->fenced($this->continuationPrefix($bytes), $eol);
        $last = $this->range->endOffset > $this->range->startOffset ? $bytes[$this->range->endOffset - 1] : '';
        $next = $bytes[$this->range->endOffset] ?? '';

        // An indented code range stops before its line ending, which stays in place.
        if ("\n" !== $last && "\r" !== $last && ("\n" === $next || "\r" === $next)) {
            $fenced = substr($fenced, 0, -\strlen($eol));
        }

        return new SourcePatch($this->range, $fenced, $this->range, $this->describe());
    }

    // Lines after the opening fence repeat the container prefix of its line:
    // block quote markers stay, list markers become spaces.
    private function continuationPrefix(string $bytes): string
    {
        $lineStart = $this->range->startOffset;

        while ($lineStart > 0 && "\n" !== $bytes[$lineStart - 1] && "\r" !== $bytes[$lineStart - 1]) {
            --$lineStart;
        }

        $prefix = substr($bytes, $lineStart, $this->range->startOffset - $lineStart);

        return (string) preg_replace('/[^>\s]/', ' ', $prefix);
    }

    private function fenced(string $prefix, string $eol): string
    {
        // One marker longer than any run in the code, so no code line closes the fence.
        // A backtick fence cannot carry a language that contains a backtick.
        $info = $this->language ?? '';
        $marker = str_contains($info, '`') ? '~' : '`';
        $longest = 2;

        if (false !== preg_match_all('/' . preg_quote($marker, '/') . '+/', $this->code, $runs)) {
            foreach ($runs[0] as $run) {
                $longest = \max($longest, \strlen($run));
            }
        }

        $fence = str_repeat($marker, $longest + 1);

        $lines = [$fence . $info, ...explode("\n", str_replace(["\r\n", "\r"], "\n", rtrim($this->code, "\r\n"))), $fence];

        return implode($eol, \array_map(
            static fn(string $line, int $index): string => 0 === $index ? $line : ('' === $line ? rtrim($prefix) : $prefix . $line),
            $lines,
            array_keys($lines),
        )) . $eol;
    }

    private function parsed(DocumentModel $model): ParsedDocumentModel
    {
        if (!$model instanceof ParsedDocumentModel) {
            throw new UnsupportedDocumentModelException('Code block operations require ParsedDocumentModel.');
        }

        return $model;
    }
}
