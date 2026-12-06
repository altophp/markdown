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
use Alto\Markdown\Lint\AfterTraversalRule;
use Alto\Markdown\Lint\BlockRule;
use Alto\Markdown\Lint\ConfigurableRule;
use Alto\Markdown\Lint\InlineRule;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\NoUndefinedReferencesOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;
use Alto\Markdown\Traversal\InlineEvent;

/**
 * A reference whose label has no definition is not a link: CommonMark
 * leaves its brackets as text. The rule scans the text of each inline
 * block for the bracket forms that the parser left as text, with code
 * spans, autolinks, raw HTML, links and images masked out.
 *
 * The traversal sends the inlines of a block right after the block, so the
 * block is checked when the next one starts, and the last one after the
 * traversal.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class NoUndefinedReferencesRule implements AfterTraversalRule, BlockRule, ConfigurableRule, InlineRule
{
    /**
     * Inline kinds whose source can hold a reference left as text.
     */
    private const array TEXTUAL = ['text', 'soft-break', 'hard-break', 'emphasis', 'strong', 'strikethrough'];

    private ?int $block = null;

    private ?ParsedDocumentModel $model = null;

    /**
     * @var list<SourceRange>
     */
    private array $masks = [];

    public function __construct(
        private readonly NoUndefinedReferencesOptions $options = new NoUndefinedReferencesOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof NoUndefinedReferencesOptions ? $options : new NoUndefinedReferencesOptions());
    }

    public function id(): string
    {
        return 'no-undefined-references';
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        $problems = $this->flush($context);
        $this->block = null;
        $this->model = null;
        $this->masks = [];

        return $problems;
    }

    public function inline(InlineEvent $event, RuleContext $context): iterable
    {
        if (!$event->model instanceof ParsedDocumentModel) {
            return [];
        }

        $this->block = $event->blockId->ordinal;
        $this->model = $event->model;

        if (!\in_array($event->kind, self::TEXTUAL, true)) {
            $this->masks[] = $event->range;
        }

        return [];
    }

    public function afterTraversal(DocumentModel $model, RuleContext $context): iterable
    {
        $problems = $this->flush($context);
        $this->block = null;
        $this->model = null;
        $this->masks = [];

        return $problems;
    }

    /**
     * @return list<LintProblem>
     */
    private function flush(RuleContext $context): array
    {
        $model = $this->model;
        $block = $this->block;

        if (null === $model || null === $block) {
            return [];
        }

        $bytes = $model->source()->bytes;
        $range = $model->range($model->currentNodeId($block));
        $needle = $this->options->shortcutSyntax ? ']' : '][';

        if (!str_contains(substr($bytes, $range->startOffset, $range->endOffset - $range->startOffset), $needle)) {
            return [];
        }

        // The block content: its line slices joined with "\n", once as
        // written and once with the masked inlines blanked out.
        $text = '';
        $masked = '';
        $segments = [];

        foreach ($model->inlineSourceView($block)->pairs as $index => [$start, $end]) {
            if ($index > 0) {
                $text .= "\n";
                $masked .= "\n";
            }

            $segments[] = [\strlen($text), $start];
            $slice = substr($bytes, $start, $end - $start);
            $text .= $slice;

            foreach ($this->masks as $mask) {
                $from = max($mask->startOffset, $start);
                $to = min($mask->endOffset, $end);

                if ($from < $to) {
                    $slice = substr_replace($slice, str_repeat("\x00", $to - $from), $from - $start, $to - $from);
                }
            }

            $masked .= $slice;
        }

        $references = $model->referenceMap();
        $severity = null;
        $problems = [];

        foreach ($this->candidates($masked, $text) as [$start, $end, $label]) {
            $trimmed = trim($label);

            if (str_starts_with($trimmed, '^') || $references->has($label) || $this->options->ignores($label)) {
                continue;
            }

            $problems[] = new LintProblem(
                $this->id(),
                \sprintf('Reference "%s" is not defined.', (string) preg_replace('/\s+/', ' ', $trimmed)),
                new SourceRange(self::sourceOffset($segments, $start), self::sourceOffset($segments, $end - 1) + 1),
                severity: $severity ??= $context->config->severityFor($this->id()),
            );
        }

        return $problems;
    }

    /**
     * Full references [text][label], collapsed references [label][] and,
     * with shortcut-syntax, shortcut references [label], as content offsets
     * (an image's "!" included) and the label as written.
     *
     * @return list<array{int, int, string}>
     */
    private function candidates(string $masked, string $text): array
    {
        $length = \strlen($masked);
        $openers = [];
        $candidates = [];

        for ($i = 0; $i < $length; ++$i) {
            $byte = $masked[$i];

            if ('\\' === $byte) {
                ++$i;

                continue;
            }

            if ('[' === $byte) {
                $openers[] = $i;

                continue;
            }

            if (']' !== $byte || [] === $openers) {
                continue;
            }

            $open = (int) array_pop($openers);
            $start = $open > 0 && '!' === $masked[$open - 1] && !self::isEscaped($masked, $open - 1) ? $open - 1 : $open;
            $close = '[' === ($masked[$i + 1] ?? '') ? self::labelEnd($masked, $i + 2) : null;

            if (null !== $close) {
                $label = $close === $i + 2
                    ? substr($text, $open + 1, $i - $open - 1)
                    : substr($text, $i + 2, $close - $i - 2);

                if (self::isLabel($label)) {
                    $candidates[] = [$start, $close + 1, $label];
                }

                $i = $close;

                continue;
            }

            if ($this->options->shortcutSyntax && ':' !== ($masked[$i + 1] ?? '')) {
                $label = substr($text, $open + 1, $i - $open - 1);

                if (self::isLabel($label)) {
                    $candidates[] = [$start, $i + 1, $label];
                }
            }
        }

        return $candidates;
    }

    /**
     * A CommonMark link label: not blank, at most 999 characters, and no
     * unescaped bracket.
     */
    private static function isLabel(string $label): bool
    {
        if ('' === trim($label) || mb_strlen($label, 'UTF-8') > 999) {
            return false;
        }

        $length = \strlen($label);

        for ($i = 0; $i < $length; ++$i) {
            if ('\\' === $label[$i]) {
                ++$i;
            } elseif ('[' === $label[$i] || ']' === $label[$i]) {
                return false;
            }
        }

        return true;
    }

    /**
     * Offset of the "]" closing a label opened before $from, or null when
     * an unescaped "[" or the end comes first.
     */
    private static function labelEnd(string $text, int $from): ?int
    {
        $length = \strlen($text);

        for ($i = $from; $i < $length; ++$i) {
            if ('\\' === $text[$i]) {
                ++$i;
            } elseif (']' === $text[$i]) {
                return $i;
            } elseif ('[' === $text[$i]) {
                return null;
            }
        }

        return null;
    }

    private static function isEscaped(string $text, int $offset): bool
    {
        $backslashes = 0;

        while ($offset - $backslashes - 1 >= 0 && '\\' === $text[$offset - $backslashes - 1]) {
            ++$backslashes;
        }

        return 1 === $backslashes % 2;
    }

    /**
     * @param list<array{int, int}> $segments content offset and source offset of each line slice
     */
    private static function sourceOffset(array $segments, int $contentOffset): int
    {
        $source = 0;

        foreach ($segments as [$content, $start]) {
            if ($content > $contentOffset) {
                break;
            }

            $source = $start + $contentOffset - $content;
        }

        return $source;
    }
}
