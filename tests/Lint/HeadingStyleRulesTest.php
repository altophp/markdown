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

namespace Alto\Markdown\Tests\Lint;

use Alto\Markdown\Exception\InvalidMarkdownArgumentException;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\HeadingPunctuationOptions;
use Alto\Markdown\Lint\Options\MaxHeadingDepthOptions;
use Alto\Markdown\Lint\Options\MaxHeadingLengthOptions;
use Alto\Markdown\Lint\Options\NoEmphasisAsHeadingOptions;
use Alto\Markdown\Lint\RuleRegistry;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\TestCase;

final class HeadingStyleRulesTest extends TestCase
{
    public function testMaxHeadingDepthReportsDeeperHeadings(): void
    {
        $markdown = "# a\n\n#### b\n\n##### c\n\nd\n======\n\n```\n###### code\n```\n";

        self::assertSame(
            [[13, 'Heading level 5 is deeper than the maximum of 4.']],
            self::offsetsAndMessages($markdown, 'max-heading-depth'),
        );
        self::assertSame(
            [[5, 'Heading level 4 is deeper than the maximum of 1.'], [13, 'Heading level 5 is deeper than the maximum of 1.']],
            self::offsetsAndMessages($markdown, 'max-heading-depth', new MaxHeadingDepthOptions(1)),
        );
    }

    public function testMaxHeadingDepthRejectsALevelOutOfRange(): void
    {
        $this->expectException(InvalidMarkdownArgumentException::class);
        $this->expectExceptionMessage('Maximum heading depth must be between 1 and 6, 7 given.');

        new MaxHeadingDepthOptions(7);
    }

    public function testMaxHeadingLengthCountsRenderedText(): void
    {
        $markdown = "# [Café](https://example.com/a/very/long/destination) **au lait**\n\nA setext heading that is long\n---\n";

        self::assertSame(
            [[68, 'Heading is 29 characters long, more than 20.']],
            self::offsetsAndMessages($markdown, 'max-heading-length', new MaxHeadingLengthOptions(20)),
        );
        self::assertSame([], self::offsetsAndMessages($markdown, 'max-heading-length'));
    }

    public function testMaxHeadingLengthPerLevel(): void
    {
        $options = new RuleRegistry()->createOptions('max-heading-length', ['max' => 10, 'per-level' => [1 => 3]]);

        self::assertSame(
            [[0, 'Heading is 5 characters long, more than 3.'], [8, 'Heading is 14 characters long, more than 10.']],
            self::offsetsAndMessages("# Short\n## Longer heading\n### Ten chars!\n", 'max-heading-length', $options),
        );
    }

    public function testMaxHeadingLengthRejectsInvalidOptions(): void
    {
        foreach ([[0, []], [10, [7 => 10]], [10, ['one' => 10]], [10, [1 => '10']], [10, [1 => 0]]] as [$max, $perLevel]) {
            try {
                new MaxHeadingLengthOptions($max, $perLevel);
                self::fail('Expected the options to be rejected.');
            } catch (InvalidMarkdownArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testHeadingPunctuationReportsAndFixesPlainTextEndings(): void
    {
        $markdown = "# Title. #\n\n## Hello !!\n\nSetext:\n===\n\n## Question?\n";

        self::assertSame(
            [[7, 'Heading must not end with punctuation ".".'], [20, 'Heading must not end with punctuation "!!".'], [31, 'Heading must not end with punctuation ":".']],
            self::offsetsAndMessages($markdown, 'heading-punctuation'),
        );
        self::assertSame("# Title #\n\n## Hello\n\nSetext\n===\n\n## Question?\n", self::fixed($markdown, 'heading-punctuation'));
    }

    public function testHeadingPunctuationSkipsCodeEntitiesAndEmphasis(): void
    {
        self::assertSame(
            [],
            self::offsetsAndMessages("# A &amp;\n\n# Use `x;`\n\n# *Emph.*\n\n# [Link.](x)\n\nText.\n\n```\n# Code.\n```\n", 'heading-punctuation'),
        );
    }

    public function testHeadingPunctuationReportsWithoutFixWhenEscapedOrAlone(): void
    {
        $problems = self::problems("# Escaped\\!\n\n# ...\n", 'heading-punctuation');

        self::assertSame(['Heading must not end with punctuation "!".', 'Heading must not end with punctuation "...".'], array_map(static fn(LintProblem $problem): string => $problem->message, $problems));
        self::assertNull($problems[0]->fix);
        self::assertNull($problems[1]->fix);
    }

    public function testHeadingPunctuationKeepsAnAtxHeadingOpen(): void
    {
        $problems = self::problems("# Issue #.\n\n# Issue#.\n\nSetext #.\n===\n", 'heading-punctuation');

        self::assertCount(3, $problems);
        self::assertNull($problems[0]->fix);
        self::assertSame("# Issue #.\n\n# Issue#\n\nSetext #\n===\n", self::fixed("# Issue #.\n\n# Issue#.\n\nSetext #.\n===\n", 'heading-punctuation'));
    }

    public function testHeadingPunctuationOption(): void
    {
        $options = new HeadingPunctuationOptions('?。');

        self::assertSame("# Why\n\n# Fin\n\n# End.\n", self::fixed("# Why?\n\n# Fin。\n\n# End.\n", 'heading-punctuation', $options));
    }

    public function testNoEmphasisAsHeadingReportsAnEmphasizedLine(): void
    {
        $markdown = "**Bold**\n\n*Italic*\n\n**Sentence.**\n\n**Two\nlines**\n\n***Both***\n\n**A** b\n\n- **Item**\n\n> **Quote**\n\n**[link](x)**\n";

        self::assertSame(
            [[0, 'Emphasis must not be used as a heading.'], [10, 'Emphasis must not be used as a heading.']],
            self::offsetsAndMessages($markdown, 'no-emphasis-as-heading'),
        );
    }

    public function testNoEmphasisAsHeadingPunctuationOption(): void
    {
        self::assertSame(
            [[0, 'Emphasis must not be used as a heading.']],
            self::offsetsAndMessages("**Note:**\n", 'no-emphasis-as-heading', new NoEmphasisAsHeadingOptions('.')),
        );
        self::assertSame([], self::offsetsAndMessages("**Note:**\n", 'no-emphasis-as-heading'));
    }

    /**
     * @return list<LintProblem>
     */
    private static function problems(string $markdown, string $rule, ?LintRuleOptions $options = null): array
    {
        return Markdown::github()->fromString($markdown)->lint((new LintConfig())->withRule($rule, options: $options))->problems;
    }

    /**
     * @return list<array{int, string}>
     */
    private static function offsetsAndMessages(string $markdown, string $rule, ?LintRuleOptions $options = null): array
    {
        return array_map(
            static fn(LintProblem $problem): array => [$problem->range->startOffset, $problem->message],
            self::problems($markdown, $rule, $options),
        );
    }

    private static function fixed(string $markdown, string $rule, ?LintRuleOptions $options = null): string
    {
        $config = (new LintConfig())->withRule($rule, options: $options);
        $fixed = Markdown::github()->fromString($markdown)->fix($config)->toMarkdown();

        self::assertSame($fixed, Markdown::github()->fromString($fixed)->fix($config)->toMarkdown());

        return $fixed;
    }
}
