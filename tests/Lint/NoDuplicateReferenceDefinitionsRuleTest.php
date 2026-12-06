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
use Alto\Markdown\Markdown;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NoDuplicateReferenceDefinitionsRuleTest extends TestCase
{
    public function testLaterDefinitionOfTheSameLabelIsReported(): void
    {
        $source = "[a] [b]\n\n[a]: /one\n[b]: /b\n[A]: /two\n[ a ]: /three\n";
        $report = Markdown::github()->fromString($source)->lint(self::config());

        self::assertSame(
            [
                'Link reference definition "a" is already defined on line 3; this one is ignored.',
                'Link reference definition "a" is already defined on line 3; this one is ignored.',
            ],
            array_map(static fn($problem): string => $problem->message, $report->problems),
        );
        self::assertSame("[A]: /two\n", substr($source, $report->problems[0]->range->startOffset, $report->problems[0]->range->endOffset - $report->problems[0]->range->startOffset));
    }

    public function testRepeatedCommentsAreSkipped(): void
    {
        $source = "# T\n\n[//]: # (one)\n[//]: # \"two\"\n[//]: <#>\n";

        self::assertTrue(Markdown::github()->fromString($source)->lint(self::config())->isClean());
    }

    public function testCommentShadowingARealDefinitionIsReported(): void
    {
        $source = "[x]\n\n[x]: #\n[x]: https://example.com\n";

        self::assertCount(1, Markdown::github()->fromString($source)->lint(self::config())->problems);
    }

    public function testNestedDuplicateIsReportedWithoutFix(): void
    {
        $source = "[a]\n\n[a]: /one\n\n> [a]: /two\n";
        $report = Markdown::github()->fromString($source)->lint(self::config());

        self::assertCount(1, $report->problems);
        self::assertNull($report->problems[0]->fix);
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function removals(): iterable
    {
        yield 'adjacent' => ["[a]\n\n[a]: /one\n[a]: /two\n", "[a]\n\n[a]: /one\n"];
        yield 'separated' => ["[a]\n\n[a]: /one\n\nText.\n\n[a]: /two\n\nEnd.\n", "[a]\n\n[a]: /one\n\nText.\n\nEnd.\n"];
        yield 'paragraph after' => ["[a]\n\n[a]: /one\n[a]: /two\nText.\n", "[a]\n\n[a]: /one\n[a]: /two\nText.\n"];
    }

    #[DataProvider('removals')]
    public function testFixRemovesTheLaterDefinitionWhenSafe(string $source, string $expected): void
    {
        self::assertSame($expected, Markdown::github()->fromString($source)->fix(self::config())->toMarkdown());
    }

    public function testFixAgreesWithTheUnusedDefinitionFix(): void
    {
        $source = "Text.\n\n[a]: /one\n[a]: /two\n";
        $unused = LintConfig::none()->withRule('no-dead-reference-definitions');

        self::assertSame(
            Markdown::github()->fromString($source)->fix($unused)->toMarkdown(),
            Markdown::github()->fromString($source)->fix($unused->withRule('no-duplicate-reference-definitions'))->toMarkdown(),
        );
    }

    private static function config(): LintConfig
    {
        return LintConfig::none()->withRule('no-duplicate-reference-definitions');
    }
}
