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
use Alto\Markdown\Lint\Options\ParagraphLayoutOptions;
use Alto\Markdown\Lint\Rule\ParagraphLayoutRule;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ParagraphLayoutRuleTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, ?int, bool}>
     */
    public static function fixes(): iterable
    {
        yield 'indented continuation line' => ["Some text\n   on two lines\n", "Some text\non two lines\n", null, true];
        yield 'indented first line' => ["   Some text\n", "Some text\n", null, true];
        yield 'in a quote' => ["> a\n>     b\n", "> a\n> b\n", null, true];
        yield 'in a list' => ["- a\n      b\n", "- a\n  b\n", null, true];
        yield 'code is left alone' => ["```\n   a\n      b\n```\n", "```\n   a\n      b\n```\n", null, true];
        yield 'indent check disabled' => ["a\n   b\n", "a\n   b\n", null, false];
        yield 'indent check disabled, wrap on, after a hard break' => ["a  \n   b\n", "a  \n   b\n", 20, false];
        yield 'a line that would open a block keeps its indent' => ["Foo\n    ***\n", "Foo\n    ***\n", null, true];
        yield 'wrap' => ["aaa bbb ccc ddd eee fff ggg hhh iii jjj\n", "aaa bbb ccc ddd eee\nfff ggg hhh iii jjj\n", 20, true];
        yield 'wrap joins short lines' => ["aaa\nbbb\nccc\n", "aaa bbb ccc\n", 20, true];
        yield 'wrap in a list' => ["- aaa bbb ccc ddd eee fff ggg hhh\n", "- aaa bbb ccc ddd\n  eee fff ggg hhh\n", 20, true];
        yield 'wrap in a quote' => ["> aaa bbb ccc ddd eee fff ggg hhh\n", "> aaa bbb ccc ddd\n> eee fff ggg hhh\n", 20, true];
        yield 'wrap leaves a table alone' => ["| aaa | bbb | ccc | ddd | eee |\n|---|---|---|---|---|\n", "| aaa | bbb | ccc | ddd | eee |\n|---|---|---|---|---|\n", 20, true];
        yield 'wrap leaves a heading alone' => ["# aaa bbb ccc ddd eee fff ggg hhh iii\n", "# aaa bbb ccc ddd eee fff ggg hhh iii\n", 20, true];
    }

    #[DataProvider('fixes')]
    public function testFixAppliesTheLayout(string $source, string $expected, ?int $width, bool $indent): void
    {
        $config = self::config($width, $indent);
        $fixed = Markdown::github()->fromString($source)->fix($config)->toMarkdown();

        self::assertSame($expected, $fixed);
        self::assertSame(
            preg_replace('/\s+/', ' ', Markdown::github()->fromString($source)->toHtml()),
            preg_replace('/\s+/', ' ', Markdown::github()->fromString($fixed)->toHtml()),
        );
        self::assertTrue(Markdown::github()->fromString($fixed)->lint($config)->isClean());
    }

    public function testItReportsEachIssueWithItsMessage(): void
    {
        $report = Markdown::github()->fromString("  a bbb ccc ddd eee fff ggg hhh iii\n")->lint(self::config(20, true));

        self::assertSame(
            ['Paragraph line must not be indented.', 'Paragraph must be wrapped at 20 characters.'],
            array_map(static fn(LintProblem $problem): string => $problem->message, $report->problems),
        );
    }

    public function testItIsCleanByDefaultOnWellFormedText(): void
    {
        self::assertTrue(Markdown::github()->fromString("a\nb\n")->lint(self::config(null, true))->isClean());
    }

    public function testItReportsOnlyTheWrapWhenIndentIsOff(): void
    {
        $report = Markdown::github()->fromString("a\n   bbb ccc ddd eee fff ggg hhh iii\n")->lint(self::config(20, false));

        self::assertSame(
            ['Paragraph must be wrapped at 20 characters.'],
            array_values(array_unique(array_map(static fn(LintProblem $problem): string => $problem->message, $report->problems))),
        );
    }

    public function testItDoesNothingWithoutWidthAndIndent(): void
    {
        self::assertTrue(Markdown::github()->fromString("a\n   b\n")->lint(self::config(null, false))->isClean());
    }

    public function testItIsReusableAcrossDocuments(): void
    {
        $rule = ParagraphLayoutRule::fromOptions(null);
        $config = LintConfig::none()->withRule('paragraph-layout');
        $first = Markdown::github()->fromString("a\n   b\n")->lint($config);
        $second = Markdown::github()->fromString("a\n   b\n")->lint($config);

        self::assertSame('paragraph-layout', $rule->id());
        self::assertCount(1, $first->problems);
        self::assertCount(1, $second->problems);
    }

    public function testItOnlyReportsIndentationByDefault(): void
    {
        $text = "A paragraph that is written on one very long line and would be wrapped if a width were set on the rule\n";
        $config = LintConfig::none()->withRule('paragraph-layout');

        self::assertTrue(Markdown::github()->fromString($text)->lint($config)->isClean());
    }

    public function testWidthBelowTheMinimumIsRejected(): void
    {
        $this->expectException(InvalidMarkdownArgumentException::class);

        new ParagraphLayoutOptions(width: 10);
    }

    private static function config(?int $width, bool $indent): LintConfig
    {
        return LintConfig::none()->withRule('paragraph-layout', options: new ParagraphLayoutOptions($width, $indent));
    }
}
