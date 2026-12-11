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

use Alto\Markdown\Lint\InlineKindFilter;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Operation\SourcePatch;
use Alto\Markdown\Operation\SourcePatchOperation;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class NoBareUrlsRule implements InlineKindFilter
{
    private const string COMMONMARK_EMAIL = '/^[a-zA-Z0-9.!#$%&\'*+\/=?^_`{|}~-]+@[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?(?:\.[a-zA-Z0-9](?:[a-zA-Z0-9-]{0,61}[a-zA-Z0-9])?)*$/';

    public function id(): string
    {
        return 'no-bare-urls';
    }

    public function inlineKinds(): array
    {
        return ['autolink'];
    }

    public function inline(InlineEvent $event, RuleContext $context): iterable
    {
        // Decided before the generator: most events are not for this rule,
        // and a generator per event costs on large documents
        if ('autolink' !== $event->kind) {
            return [];
        }

        return $this->checkInline($event, $context);
    }

    /**
     * @return \Generator<LintProblem>
     */
    private function checkInline(InlineEvent $event, RuleContext $context): \Generator
    {
        $source = substr(
            $event->model->source()->bytes,
            $event->range->startOffset,
            $event->range->endOffset - $event->range->startOffset,
        );

        $bytes = $event->model->source()->bytes;
        $explicit = $event->range->startOffset > 0
            && '<' === $bytes[$event->range->startOffset - 1]
            && ($bytes[$event->range->endOffset] ?? '') === '>';

        if ($explicit || str_starts_with($source, '<')) {
            return;
        }

        yield new LintProblem(
            $this->id(),
            'Bare URL should be an explicit link.',
            $event->range,
            new SourcePatchOperation(new SourcePatch($event->range, self::explicitLink($source), $event->range, 'make bare URL an explicit link')),
            severity: $context->config->severityFor($this->id()),
        );
    }

    /**
     * Markdown that renders the same link in every profile.
     *
     * A URL with a scheme, and an e-mail address that CommonMark accepts,
     * become angle-bracket autolinks: same text, same destination. A "www."
     * URL cannot: CommonMark requires a scheme inside angle brackets, so
     * "<www.example.com>" is plain text. It becomes an inline link that keeps
     * the text and points where GFM points it, "http://" plus the text. So do
     * e-mail addresses that only GFM accepts (an "_" in the domain).
     */
    private static function explicitLink(string $url): string
    {
        if (str_starts_with($url, 'www.')) {
            return '[' . self::escape($url) . '](http://' . self::escape($url) . ')';
        }

        if (str_contains($url, '://') || 1 === preg_match(self::COMMONMARK_EMAIL, $url)) {
            return '<' . $url . '>';
        }

        return '[' . self::escape($url) . '](mailto:' . self::escape($url) . ')';
    }

    /**
     * Backslash-escape the ASCII punctuation that is syntax in link text or
     * in a link destination. An escaped character renders as itself.
     */
    private static function escape(string $text): string
    {
        return addcslashes($text, '\\`*_[]()<>&!~|');
    }
}
