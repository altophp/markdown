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
use Alto\Markdown\Lint\Options\MaxLineLengthOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class MaxLineLengthRule implements AfterTraversalRule, BlockRule, ConfigurableRule
{
    /**
     * A token that cannot be broken: a URL, an autolink or a link
     * destination.
     */
    private const string UNBREAKABLE = '~(?:[a-z][a-z0-9+.-]*://|www\.|mailto:|\]\(|<[a-z][a-z0-9+.-]*:)~i';

    /**
     * @var list<BlockEvent>
     */
    private array $events = [];

    public function __construct(
        private readonly MaxLineLengthOptions $options = new MaxLineLengthOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof MaxLineLengthOptions ? $options : new MaxLineLengthOptions());
    }

    public function id(): string
    {
        return 'max-line-length';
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
        $max = $this->options->max;
        $exempt = $blocks->linesOf($this->isExempt(...));
        $bytes = $model->source()->bytes;
        $lines = $model->source()->lineIndex();
        $count = $lines->lineCount();

        for ($line = 1; $line <= $count; ++$line) {
            $start = $lines->lineStartOffset($line);
            $end = $line < $count ? $lines->lineStartOffset($line + 1) : \strlen($bytes);
            $end = $start + \strlen(rtrim(substr($bytes, $start, $end - $start), "\r\n"));

            // A code point takes at least one byte.
            if ($end - $start <= $max || isset($exempt[$line])) {
                continue;
            }

            $length = $lines->column($end) - $lines->column($start);

            if ($length <= $max) {
                continue;
            }

            $limit = $this->offsetOfColumn($bytes, $start, $end, $max);
            $text = substr($bytes, $start, $end - $start);

            if ($this->isAccepted($text, $limit - $start)) {
                continue;
            }

            yield new LintProblem(
                $this->id(),
                \sprintf('Line is %d characters long, more than %d.', $length, $max),
                new SourceRange($limit, $end),
                severity: $context->config->severityFor($this->id()),
            );
        }
    }

    private function isExempt(BlockEvent $event): bool
    {
        return match ($event->kind->name) {
            FrontMatterExtension::BLOCK_KIND, 'link-reference-definition', 'html-block' => true,
            'atx-heading', 'setext-heading' => !$this->options->headings,
            'fenced-code', 'indented-code' => !$this->options->codeBlocks,
            GfmExtension::TABLE_KIND => !$this->options->tables,
            default => false,
        };
    }

    private function isAccepted(string $line, int $limit): bool
    {
        if (null !== $this->options->ignorePattern && 1 === preg_match($this->options->ignorePattern, $line)) {
            return true;
        }

        if (!$this->options->ignoreUrls || 1 === preg_match('/\s/', substr($line, $limit))) {
            return false;
        }

        // The overflow is the end of the token that crosses the limit.
        $before = substr($line, 0, $limit);
        $tokenStart = \strlen($before) - \strlen((string) preg_replace('/^.*\s/s', '', $before));

        return 1 === preg_match(self::UNBREAKABLE, substr($line, $tokenStart));
    }

    /**
     * Byte offset just after the first $column code points of the line.
     */
    private function offsetOfColumn(string $bytes, int $start, int $end, int $column): int
    {
        $offset = $start;

        while ($column > 0 && $offset < $end) {
            ++$offset;

            while ($offset < $end && 0x80 === (\ord($bytes[$offset]) & 0xC0)) {
                ++$offset;
            }

            --$column;
        }

        return $offset;
    }
}
