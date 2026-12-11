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

namespace Alto\Markdown\Lint\Link;

use Alto\Markdown\Document\ParsedDocumentModel;
use Alto\Markdown\MarkdownDocument;
use Alto\Markdown\Traversal\BlockEvent;
use Alto\Markdown\Traversal\InlineEvent;
use Alto\Markdown\Traversal\TapeDocumentTraversal;
use Alto\Markdown\Traversal\TraversalOptions;
use Alto\Markdown\Traversal\TraversalVisitor;

/**
 * The fragments a document answers to: the GitHub anchors of its headings,
 * and its HTML anchors (the id of any element, the name of an <a> element).
 * It holds strings only, so a resolver can keep it after the document is
 * gone.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class DocumentAnchors
{
    /**
     * @var array<string, true>
     */
    private array $headings;

    /**
     * @var array<string, true>
     */
    private array $html;

    /**
     * @var array<string, true>
     */
    private array $lowercaseHtml;

    /**
     * @param list<string> $headings heading anchors, lowercase as GitHub writes them
     * @param list<string> $html     HTML anchors, as written
     */
    public function __construct(array $headings = [], array $html = [])
    {
        $this->headings = array_fill_keys($headings, true);
        $this->html = array_fill_keys($html, true);
        $this->lowercaseHtml = array_fill_keys(array_map(static fn(string $anchor): string => mb_strtolower($anchor, 'UTF-8'), $html), true);
    }

    /**
     * The heading anchors, as given to the constructor: with html(), what
     * a cache stores to build the same object again.
     *
     * @return list<string>
     */
    public function headings(): array
    {
        return array_map(strval(...), array_keys($this->headings));
    }

    /**
     * The HTML anchors, as written.
     *
     * @return list<string>
     */
    public function html(): array
    {
        return array_map(strval(...), array_keys($this->html));
    }

    public static function fromDocument(MarkdownDocument $document): self
    {
        $model = $document->model();

        if (!$model instanceof ParsedDocumentModel) {
            return new self();
        }

        $bytes = $model->source()->bytes;

        // Without an "id" or "name" attribute, the document has no HTML anchor
        if (1 !== preg_match('/[\s"\'\/](?:id|name)\s*=/i', $bytes)) {
            return new self($model->headingAnchors());
        }

        $visitor = new class implements TraversalVisitor {
            /**
             * @var list<string>
             */
            public array $anchors = [];

            public function enterBlock(BlockEvent $event): void
            {
                if ('html-block' === $event->kind->name) {
                    $this->collect($event->model->source()->bytes, $event->range->startOffset, $event->range->endOffset);
                }
            }

            public function leaveBlock(BlockEvent $event): void {}

            public function inline(InlineEvent $event): void
            {
                if ('html-inline' === $event->kind) {
                    $this->collect($event->model->source()->bytes, $event->range->startOffset, $event->range->endOffset);
                }
            }

            private function collect(string $bytes, int $start, int $end): void
            {
                array_push($this->anchors, ...HtmlAnchors::collect(substr($bytes, $start, $end - $start)));
            }
        };

        new TapeDocumentTraversal()->traverse($model, $visitor, new TraversalOptions(includeInlines: true));

        return new self($model->headingAnchors(), $visitor->anchors);
    }

    /**
     * Whether the fragment (without "#", percent-decoded) names a heading
     * or, with $htmlAnchors, an HTML anchor. With $ignoreCase, the
     * comparison ignores case.
     */
    public function has(string $fragment, bool $htmlAnchors = true, bool $ignoreCase = true): bool
    {
        $key = $ignoreCase ? mb_strtolower($fragment, 'UTF-8') : $fragment;

        if (isset($this->headings[$key])) {
            return true;
        }

        if (!$htmlAnchors) {
            return false;
        }

        return $ignoreCase ? isset($this->lowercaseHtml[$key]) : isset($this->html[$fragment]);
    }
}
