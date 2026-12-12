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
use Alto\Markdown\Lint\Options\ListMarkerStyleOptions;
use Alto\Markdown\Lint\Options\OrderedListNumberingOptions;
use Alto\Markdown\Lint\Rule\ListMarker;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\TestCase;

final class ListRulesTest extends TestCase
{
    public function testListMarkerStyleConsistentTakesTheFirstBulletMarker(): void
    {
        $markdown = "* a\n  - b\n\nText\n\n- c\n\n```\n- code\n```\n\n> - quoted\n\n1. ordered\n";

        self::assertSame(
            [[6, 'List marker must be "*", not "-".'], [17, 'List marker must be "*", not "-".'], [40, 'List marker must be "*", not "-".']],
            self::offsetsAndMessages($markdown, 'list-marker-style'),
        );
        self::assertSame(
            "* a\n  * b\n\nText\n\n* c\n\n```\n- code\n```\n\n> * quoted\n\n1. ordered\n",
            self::fixed($markdown, 'list-marker-style'),
        );
    }

    public function testListMarkerStyleWithAFixedMarker(): void
    {
        $options = new ListMarkerStyleOptions('plus');

        self::assertSame("- a\n* b\n", self::fixed("- a\n* b\n", 'list-marker-style', $options, clean: false));
        self::assertSame("+ a\n\nText\n\n+ b\n", self::fixed("- a\n\nText\n\n* b\n", 'list-marker-style', $options));
        self::assertSame([], self::offsetsAndMessages("+ a\n", 'list-marker-style', $options));
        self::assertSame([], self::offsetsAndMessages("1. a\n2. b\n", 'list-marker-style'));
    }

    public function testListMarkerStyleReportsWithoutFixWhenTheFixWouldMergeLists(): void
    {
        $problems = self::problems("- a\n\n* b\n", 'list-marker-style', new ListMarkerStyleOptions('dash'));

        self::assertCount(1, $problems);
        self::assertNull($problems[0]->fix);
    }

    public function testConsistentListMarkerStyleAcceptsMarkersThatSeparateLists(): void
    {
        self::assertSame([], self::offsetsAndMessages("- a\n\n* b\n", 'list-marker-style'));
    }

    public function testListsInDifferentItemsDoNotBlockEachOtherFix(): void
    {
        $options = new ListMarkerStyleOptions('dash');

        self::assertSame("- a\n  - x\n-\n  - y\n", self::fixed("- a\n  - x\n-\n  * y\n", 'list-marker-style', $options));
    }

    public function testListMarkerStyleRejectsAnUnknownStyle(): void
    {
        $this->expectException(InvalidMarkdownArgumentException::class);

        new ListMarkerStyleOptions('bullet');
    }

    public function testOrderedListNumberingConsistentChoosesPerList(): void
    {
        $markdown = "1. a\n1. b\n3. c\n\nText\n\n3. a\n5. b\n\nText\n\n1. only\n";

        self::assertSame(
            [[10, 'Ordered list item must be numbered 1, not 3.'], [27, 'Ordered list item must be numbered 4, not 5.']],
            self::offsetsAndMessages($markdown, 'ordered-list-numbering'),
        );
        self::assertSame(
            "1. a\n1. b\n1. c\n\nText\n\n3. a\n4. b\n\nText\n\n1. only\n",
            self::fixed($markdown, 'ordered-list-numbering'),
        );
    }

    public function testOrderedListNumberingStyles(): void
    {
        self::assertSame("1. a\n1. b\n", self::fixed("1. a\n2. b\n", 'ordered-list-numbering', new OrderedListNumberingOptions('one')));
        self::assertSame("0) a\n1) b\n", self::fixed("0) a\n0) b\n", 'ordered-list-numbering', new OrderedListNumberingOptions('ordered')));
        self::assertSame([], self::offsetsAndMessages("- a\n- b\n", 'ordered-list-numbering'));
    }

    public function testOrderedListNumberingFixesAWiderNumberOnlyOnASingleLineItem(): void
    {
        $markdown = "1. a\n1. b\n1. c\n1. d\n1. e\n1. f\n1. g\n1. h\n1. i\n1. j\n1. k\n";
        $options = new OrderedListNumberingOptions('ordered');

        self::assertSame(
            "1. a\n2. b\n3. c\n4. d\n5. e\n6. f\n7. g\n8. h\n9. i\n10. j\n11. k\n",
            self::fixed($markdown, 'ordered-list-numbering', $options),
        );

        $problems = self::problems("1. a\n1. b\n1. c\n1. d\n1. e\n1. f\n1. g\n1. h\n1. i\n1. j\n   more\n", 'ordered-list-numbering', $options);

        self::assertNotNull($problems[7]->fix);
        self::assertNull($problems[8]->fix);
    }

    public function testOrderedListNumberingRejectsAnUnknownStyle(): void
    {
        $this->expectException(InvalidMarkdownArgumentException::class);

        new OrderedListNumberingOptions('zero');
    }

    public function testListIndentReportsMisalignedSiblings(): void
    {
        self::assertSame(
            [[5, 'List item marker must start at column 1, as the first item of the list.']],
            self::offsetsAndMessages("- a\n - b\n", 'list-indent'),
        );
        self::assertSame(
            [[19, 'List item marker must start at column 5, as the first item of the list.']],
            self::offsetsAndMessages("> - a\n>   - b\n>    - c\n", 'list-indent'),
        );
    }

    public function testListIndentAcceptsOrderedItemsAlignedOnTheirDelimiter(): void
    {
        self::assertSame([], self::offsetsAndMessages(" 9. a\n10. b\n\nText\n\n9. a\n10. b\n", 'list-indent'));
    }

    public function testListIndentReportsNestedListsAwayFromTheParentContent(): void
    {
        self::assertSame(
            [[8, 'Nested list must start at column 3, the content column of its parent item.']],
            self::offsetsAndMessages("- a\n    - b\n    - c\n", 'list-indent'),
        );
        self::assertSame(
            [],
            self::offsetsAndMessages("- a\n  - b\n\n1. a\n   - b\n\n10. a\n    - b\n\n-   a\n    - b\n\n-\n  a\n  - b\n\n- a\n\t- b\n", 'list-indent'),
        );
    }

    public function testListMarkerReadsTheMarkerBackFromTheContent(): void
    {
        self::assertSame([0, 1, false], ListMarker::range('- a', 2));
        self::assertSame([2, 5, true], ListMarker::range('  10) a', 6));
        self::assertSame([12, 0, 2], ListMarker::ordered('12.  a', 5));
        self::assertNull(ListMarker::range('a', 1));
        self::assertNull(ListMarker::ordered('x. a', 3));
        self::assertNull(ListMarker::ordered('. a', 2));
        self::assertNull(ListMarker::bulletOffset('1. a', 3));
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
     * Fix the Markdown, and check that a second fix pass changes nothing.
     */
    private static function fixed(string $markdown, string $rule, ?LintRuleOptions $options = null, bool $clean = true): string
    {
        $config = (new LintConfig())->withRule($rule, options: $options);
        $fixed = Markdown::github()->fromString($markdown)->fix($config)->toMarkdown();
        $again = Markdown::github()->fromString($fixed);

        self::assertSame($fixed, $again->fix($config)->toMarkdown());

        if ($clean) {
            self::assertTrue(Markdown::github()->fromString($fixed)->lint($config)->isClean());
        }

        return $fixed;
    }
}
