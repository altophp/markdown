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
use Alto\Markdown\Lint\Options\BlankLinesAroundOptions;
use Alto\Markdown\Lint\Options\MaxLineLengthOptions;
use Alto\Markdown\Lint\Options\NoMultipleBlankLinesOptions;
use Alto\Markdown\Lint\RuleRegistry;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\TestCase;

final class BlankLineAndLengthRulesTest extends TestCase
{
    public function testBlankLineCannotTurnAHeadingIntoIndentedCode(): void
    {
        $config = LintConfig::none()->withRule('blank-lines-around');
        foreach (['    ', "\t", "   \t"] as $indent) {
            $source = "[r]: /x\n{$indent}Heading\n===\n";
            $document = Markdown::github()->fromString($source);
            $report = $document->lint($config);
            self::assertCount(1, $report);
            self::assertNull($report->problems[0]->fix);
            self::assertSame($source, $document->fix($config)->toMarkdown());
            self::assertSame("<h1>Heading</h1>\n", $document->toHtml());
        }

        $document = Markdown::github()->fromString("[r]: /x\n   Heading\n===\n");
        self::assertSame("[r]: /x\n\n   Heading\n===\n", $document->fix($config)->toMarkdown());
    }

    public function testMaxLineLengthCountsCodePoints(): void
    {
        $options = new MaxLineLengthOptions(max: 10);

        self::assertSame(
            [[10, 'Line is 19 characters long, more than 10.']],
            self::offsetsAndMessages("word word word word\néééééééééé\n", 'max-line-length', $options),
        );
        self::assertSame(
            [[45, 'Line is 11 characters long, more than 10.']],
            self::offsetsAndMessages("\xEF\xBB\xBFéééééééééé\r\nééééééééééé\r\n", 'max-line-length', $options),
        );
    }

    public function testMaxLineLengthSkipsExemptBlocks(): void
    {
        $markdown = <<<'MD'
            ---
            title: a front matter line that is long
            ---
            [ref]: https://example.com/a-long-reference-definition
            <div>a long line of HTML in an HTML block</div>

            ```
            a long line of code in a fenced block
            ```

                a long line of code in an indented block

            | a long table header | b |
            | --- | --- |
            MD;
        $options = new MaxLineLengthOptions(max: 20);

        self::assertSame([], self::offsetsAndMessages($markdown, 'max-line-length', $options));
        self::assertCount(3, self::problems($markdown, 'max-line-length', new MaxLineLengthOptions(max: 20, codeBlocks: true, tables: true)));
    }

    public function testMaxLineLengthChecksHeadingsUnlessDisabled(): void
    {
        $markdown = "# A heading that is long\n\nSetext heading that is long\n---\n";

        self::assertCount(2, self::problems($markdown, 'max-line-length', new MaxLineLengthOptions(max: 20)));
        self::assertSame([], self::offsetsAndMessages($markdown, 'max-line-length', new MaxLineLengthOptions(max: 20, headings: false)));
    }

    public function testMaxLineLengthAcceptsAnOverflowThatIsAUrl(): void
    {
        $options = new MaxLineLengthOptions(max: 20);
        $markdown = "See https://example.com/a/long/path\nSee <https://example.com/a/long/path>\nSee [the guide](docs/a/long/path.md)\nSee www.example.com/a/long/path\n";

        self::assertSame([], self::offsetsAndMessages($markdown, 'max-line-length', $options));
        self::assertCount(4, self::problems($markdown, 'max-line-length', new MaxLineLengthOptions(max: 20, ignoreUrls: false)));
        self::assertSame(
            [[20, 'Line is 39 characters long, more than 20.'], [60, 'Line is 28 characters long, more than 20.']],
            self::offsetsAndMessages("See [the guide](docs/guide.md) and more\nSee unbreakablewordsthatgoon\n", 'max-line-length', $options),
        );
    }

    public function testMaxLineLengthIgnorePattern(): void
    {
        $options = new MaxLineLengthOptions(max: 10, ignorePattern: '/^\| /');

        self::assertSame([], self::offsetsAndMessages("| not | a | table |\n", 'max-line-length', $options));
    }

    public function testMaxLineLengthRejectsInvalidOptions(): void
    {
        try {
            new MaxLineLengthOptions(max: 0);
            self::fail('Expected a maximum of 0 to be rejected.');
        } catch (InvalidMarkdownArgumentException $error) {
            self::assertSame('Maximum line length must be at least 1, 0 given.', $error->getMessage());
        }

        $this->expectException(InvalidMarkdownArgumentException::class);

        new RuleRegistry()->createOptions('max-line-length', ['ignore-pattern' => '/(/']);
    }

    public function testNoMultipleBlankLinesReportsAndFixesRuns(): void
    {
        $markdown = "\n\n# Guide\n\n\n  \nText\n- a\n\n\n  b\n";

        self::assertSame(
            [[1, 'Expected at most 1 consecutive blank line, found 2.'], [11, 'Expected at most 1 consecutive blank line, found 3.'], [25, 'Expected at most 1 consecutive blank line, found 2.']],
            self::offsetsAndMessages($markdown, 'no-multiple-blank-lines'),
        );
        self::assertSame("\n# Guide\n\nText\n- a\n\n  b\n", self::fixed($markdown, 'no-multiple-blank-lines'));
    }

    public function testNoMultipleBlankLinesSkipsCodeHtmlFrontMatterAndTheEndOfTheDocument(): void
    {
        $markdown = "---\na: 1\n\n\nb: 2\n---\n```\na\n\n\nb\n```\n\n    a\n\n\n    b\n\n<pre>\na\n\n\nb\n</pre>\n\nText\n\n\n";

        self::assertSame([], self::offsetsAndMessages($markdown, 'no-multiple-blank-lines'));
    }

    public function testNoMultipleBlankLinesMaxOption(): void
    {
        self::assertSame([], self::offsetsAndMessages("a\n\n\nb\n", 'no-multiple-blank-lines', new NoMultipleBlankLinesOptions(2)));
        self::assertSame("a\n\n\nb\n", self::fixed("a\n\n\n\n\nb\n", 'no-multiple-blank-lines', new NoMultipleBlankLinesOptions(2)));
        self::assertSame(
            [[4, 'Expected at most 2 consecutive blank lines, found 3.']],
            self::offsetsAndMessages("a\n\n\n\nb\n", 'no-multiple-blank-lines', new NoMultipleBlankLinesOptions(2)),
        );

        $this->expectException(InvalidMarkdownArgumentException::class);

        new NoMultipleBlankLinesOptions(0);
    }

    public function testNoMultipleBlankLinesFixComposesWithTrailingSpacesAndFinalNewline(): void
    {
        $config = (new LintConfig())->withRule('no-multiple-blank-lines')->withRule('no-trailing-spaces')->withRule('final-newline');
        $fixed = Markdown::github()->fromString("a\n\n  \n\t\nb\n\n\n")->fix($config)->toMarkdown();

        self::assertSame("a\n\nb\n", $fixed);
        self::assertTrue(Markdown::github()->fromString($fixed)->lint($config)->isClean());
    }

    public function testBlankLinesAroundReportsTopLevelBlocksAndFixesThem(): void
    {
        $markdown = "# A\nText\n## B\n- a\n- b\n\nPara\n```\ncode\n```\n| a |\n| - |\n| 1 |\n\nEnd\n";

        self::assertSame(
            [
                [0, 'Heading must be followed by a blank line.'],
                [9, 'Heading must be preceded by a blank line.'],
                [14, 'List must be preceded by a blank line.'],
                [28, 'Fenced code block must be preceded by a blank line.'],
                [41, 'Table must be preceded by a blank line.'],
            ],
            self::offsetsAndMessages($markdown, 'blank-lines-around'),
        );
        self::assertSame(
            "# A\n\nText\n\n## B\n\n- a\n- b\n\nPara\n\n```\ncode\n```\n\n| a |\n| - |\n| 1 |\n\nEnd\n",
            self::fixed($markdown, 'blank-lines-around'),
        );
    }

    public function testBlankLinesAroundReportsNestedBlocksWithoutFix(): void
    {
        $problems = self::problems("> # Quoted\n> text\n\n- a\n  ```\n  x\n  ```\n", 'blank-lines-around');

        self::assertSame(['Heading must be followed by a blank line.', 'Fenced code block must be preceded by a blank line.'], array_map(static fn(LintProblem $problem): string => $problem->message, $problems));
        self::assertNull($problems[0]->fix);
        self::assertNull($problems[1]->fix);
    }

    public function testBlankLinesAroundAcceptsDocumentEdgesAndFrontMatter(): void
    {
        self::assertSame([], self::offsetsAndMessages("---\ntitle: Guide\n---\n# Guide\n\n- a\n- b\n", 'blank-lines-around'));
        self::assertSame([], self::offsetsAndMessages("- a\n  - b\n  - c\n- d\n", 'blank-lines-around'));
    }

    public function testBlankLinesAroundOptionsDisableBlockKinds(): void
    {
        $markdown = "# A\n- a\n```\nx\n```\n| a |\n| - |\n";

        self::assertSame([], self::offsetsAndMessages($markdown, 'blank-lines-around', new BlankLinesAroundOptions(false, false, false, false)));
        self::assertSame(
            [[4, 'List must be preceded by a blank line.'], [4, 'List must be followed by a blank line.']],
            self::offsetsAndMessages($markdown, 'blank-lines-around', new BlankLinesAroundOptions(headings: false, fences: false, tables: false)),
        );
    }

    public function testBlankLinesAroundUsesTheDominantLineEnding(): void
    {
        self::assertSame("# A\r\n\r\nText\r\n", self::fixed("# A\r\nText\r\n", 'blank-lines-around'));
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

    /**
     * Fix the Markdown, and check that the result is clean and stable.
     */
    private static function fixed(string $markdown, string $rule, ?LintRuleOptions $options = null): string
    {
        $config = (new LintConfig())->withRule($rule, options: $options);
        $fixed = Markdown::github()->fromString($markdown)->fix($config)->toMarkdown();

        self::assertTrue(Markdown::github()->fromString($fixed)->lint($config)->isClean());
        self::assertSame($fixed, Markdown::github()->fromString($fixed)->fix($config)->toMarkdown());

        return $fixed;
    }
}
