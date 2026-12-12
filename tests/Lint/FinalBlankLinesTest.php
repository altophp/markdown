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

use Alto\Markdown\Fixer\FixPlan;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Rule\FinalNewlineRule;
use Alto\Markdown\Markdown;
use Alto\Markdown\Operation\FinalNewlineOperationFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(FinalNewlineRule::class)]
#[CoversClass(FinalNewlineOperationFactory::class)]
#[CoversClass(FixPlan::class)]
final class FinalBlankLinesTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideTrailingBlankLines(): iterable
    {
        yield 'lf' => ["# T\n\nx\n\n\n\n", "# T\n\nx\n"];
        yield 'crlf' => ["x\r\n\r\n\r\n", "x\r\n"];
        yield 'cr' => ["x\r\r\r", "x\r"];
        yield 'whitespace-only lines' => ["x\n  \n\t\n\n", "x\n"];
        yield 'after a list' => ["- a\n\n\n", "- a\n"];
        yield 'after indented code' => ["    code\n\n\n", "    code\n"];
        yield 'after front matter only' => ["---\na: b\n---\n\n\n", "---\na: b\n---\n"];
        yield 'blank document' => ["\n\n\n", "\n"];
    }

    #[DataProvider('provideTrailingBlankLines')]
    public function testFinalNewlineReportsAndRemovesExtraBlankLines(string $source, string $expected): void
    {
        $config = LintConfig::none()->withRule('final-newline');
        $report = Markdown::github()->fromString($source)->lint($config);

        self::assertCount(1, $report);
        self::assertSame('Document must end with a single newline.', $report->problems[0]->message);
        self::assertSame($expected, Markdown::github()->fromString($source)->fix($config)->toMarkdown());
        self::assertSame($expected, Markdown::github()->fromString($source)->format()->toMarkdown());
        self::assertTrue(Markdown::github()->fromString($expected)->lint($config)->isClean());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideBlankLinesOwnedByTheLastBlock(): iterable
    {
        yield 'unclosed fence' => ["```\ncode\n\n\n"];
        yield 'unclosed html comment' => ["<!--\nx\n\n\n"];
        yield 'single final newline' => ["x\n"];
        yield 'single final crlf' => ["x\r\n"];
        yield 'empty document' => [''];
    }

    #[DataProvider('provideBlankLinesOwnedByTheLastBlock')]
    public function testBlankLinesInsideTheLastBlockAreContent(string $source): void
    {
        $config = LintConfig::none()->withRule('final-newline');

        self::assertTrue(Markdown::github()->fromString($source)->lint($config)->isClean());
        self::assertSame($source, Markdown::github()->fromString($source)->format()->toMarkdown());
    }

    public function testMissingFinalNewlineKeepsItsMessage(): void
    {
        $report = Markdown::github()->fromString('x')->lint(LintConfig::none()->withRule('final-newline'));

        self::assertSame('Document must end with a newline.', $report->problems[0]->message);
    }

    /**
     * A last line of only whitespace with no line ending is removed, so a
     * second fix has nothing left to do.
     */
    #[DataProvider('provideWhitespaceOnlyLastLines')]
    public function testWhitespaceOnlyLastLineIsRemovedInOneFix(string $source, string $expected): void
    {
        foreach ([LintConfig::none()->withRule('final-newline'), LintConfig::none()->withRule('final-newline')->withRule('no-trailing-spaces')] as $config) {
            $fixed = Markdown::github()->fromString($source)->fix($config)->toMarkdown();

            self::assertSame($expected, $fixed);
            self::assertTrue(Markdown::github()->fromString($fixed)->lint($config)->isClean());
        }
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideWhitespaceOnlyLastLines(): iterable
    {
        yield 'spaces' => ["foo\n   ", "foo\n"];
        yield 'tab after blank lines' => ["foo\n\n\t", "foo\n"];
        yield 'crlf' => ["foo\r\n  ", "foo\r\n"];
    }

    public function testWhitespaceInAnUnclosedFenceGetsALineEnding(): void
    {
        $config = LintConfig::none()->withRule('final-newline');

        self::assertSame("```\ncode\n  \n", Markdown::github()->fromString("```\ncode\n  ")->fix($config)->toMarkdown());
    }

    /**
     * Trailing spaces on the removed lines and the removal itself are two
     * nested deletions: the fix keeps the outer one instead of failing.
     */
    public function testNestedDeletionsFromTwoRulesCompose(): void
    {
        $config = LintConfig::none()->withRule('final-newline')->withRule('no-trailing-spaces');
        $document = Markdown::github()->fromString("x  \n  \n \t\n\n");

        self::assertCount(4, $document->lint($config));
        self::assertSame("x\n", $document->fix($config)->toMarkdown());
    }

    public function testFormattingReachesAFixedPointInOnePass(): void
    {
        $once = Markdown::commonmark()->fromString("\n    \n    foo\n    \n\n")->format()->toMarkdown();

        self::assertSame("\n\n    foo\n", $once);
        self::assertSame($once, Markdown::commonmark()->fromString($once)->format()->toMarkdown());
    }
}
