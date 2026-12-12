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

use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\NoDeadReferenceDefinitionsOptions;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NoDeadReferenceDefinitionsRuleTest extends TestCase
{
    private const string COMMENTS = "# T\n\n[//]: # (comment)\n[//]: # \"other\"\n[comment]: #\n\nText.\n";

    public function testCommentIdiomIsIgnoredByDefault(): void
    {
        $report = Markdown::github()->fromString(self::COMMENTS)->lint(self::config());

        self::assertTrue($report->isClean());
    }

    public function testCommentIdiomCanBeReported(): void
    {
        $report = Markdown::github()->fromString(self::COMMENTS)->lint(self::config(new NoDeadReferenceDefinitionsOptions(ignoreComments: false)));

        self::assertCount(3, $report->problems);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function removals(): iterable
    {
        yield 'last line' => ["Read.\n\n[guide]: https://example.com\n", "Read.\n"];
        yield 'last line without newline' => ["Read.\n\n[guide]: https://example.com", "Read.\n"];
        yield 'first line' => ["[guide]: https://example.com\n\n# T\n", "# T\n"];
        yield 'between paragraphs' => ["A.\n\n[guide]: /g\n\nB.\n", "A.\n\nB.\n"];
        yield 'title on the next line' => ["A.\n\n[guide]: /g\n  \"Title\"\n\nB.\n", "A.\n\nB.\n"];
        yield 'among used definitions' => ["[a] [c]\n\n[a]: /a\n[b]: /b\n[c]: /c\n", "[a] [c]\n\n[a]: /a\n[c]: /c\n"];
        yield 'two unused in a row' => ["A.\n\n[a]: /a\n[b]: /b\n\nB.\n", "A.\n\n\nB.\n"];
        yield 'after a list at the end' => ["- item\n\n[a]: /a\n", "- item\n"];
        yield 'two unused at the end, blank line between' => ["text\n\n[a]: x\n\n[b]: y\n", "text\n"];
        yield 'three at the end, middle one used' => ["[b]\n\n[a]: x\n\n[b]: y\n\n[c]: z\n", "[b]\n\n[b]: y\n"];
        yield 'crlf' => ["A.\r\n\r\n[a]: /a\r\n\r\nB.\r\n", "A.\r\n\r\nB.\r\n"];
    }

    #[DataProvider('removals')]
    public function testFixRemovesTheDefinition(string $source, string $expected): void
    {
        $fixed = Markdown::github()->fromString($source)->fix(self::config())->toMarkdown();

        self::assertSame($expected, $fixed);
        self::assertSame(Markdown::github()->fromString($source)->toHtml(), Markdown::github()->fromString($fixed)->toHtml());
        self::assertTrue(Markdown::github()->fromString($fixed)->lint(self::config())->isClean());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function unsafeRemovals(): iterable
    {
        yield 'paragraph text follows' => ["[a]: /a\n2. not a list\n"];
        yield 'html follows' => ["[a]: /a\n<custom>\n"];
        yield 'indented text follows' => ["A.\n\n[a]: /a\n\n    not code\n"];
        yield 'list on both sides' => ["- one\n\n[a]: /a\n\n- two\n"];
        yield 'list on both sides with two definitions' => ["- one\n\n[a]: /a\n[b]: /b\n\n- two\n"];
        yield 'indented code on both sides' => ["    one\n\n[a]: /a\n\nTwo.\n"];
        yield 'inside a block quote' => ["> [a]: /a\n"];
        yield 'inside a list item' => ["- [a]: /a\n"];
    }

    #[DataProvider('unsafeRemovals')]
    public function testFixNeverChangesTheRendering(string $source): void
    {
        $fixed = Markdown::github()->fromString($source)->fix(self::config())->toMarkdown();

        self::assertSame(Markdown::github()->fromString($source)->toHtml(), Markdown::github()->fromString($fixed)->toHtml());
    }

    public function testDefinitionUsedOnlyInATableCellIsUsed(): void
    {
        $source = "| a | b |\n|---|---|\n| [x][r] | [y] |\n\n[r]: https://example.com\n[y]: /y\n";

        self::assertTrue(Markdown::github()->fromString($source)->lint(self::config())->isClean());
    }

    public function testDefinitionUsedOnlyInATableHeaderIsUsed(): void
    {
        $source = "| [h][r] |\n|---|\n| a |\n\n[r]: /r\n";

        self::assertTrue(Markdown::github()->fromString($source)->lint(self::config())->isClean());
    }

    public function testDefinitionsInContainersAreReportedWithoutFix(): void
    {
        $report = Markdown::github()->fromString("> [a]: /a\n")->lint(self::config());

        self::assertCount(1, $report->problems);
        self::assertNull($report->problems[0]->fix);
    }

    private static function config(?NoDeadReferenceDefinitionsOptions $options = null): LintConfig
    {
        return LintConfig::none()->withRule('no-dead-reference-definitions', options: $options);
    }
}
