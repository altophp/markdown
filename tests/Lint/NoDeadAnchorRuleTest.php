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
use Alto\Markdown\Lint\Options\NoDeadAnchorOptions;
use Alto\Markdown\Lint\RuleRegistry;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\TestCase;

final class NoDeadAnchorRuleTest extends TestCase
{
    public function testHtmlIdAndNameAttributesAreTargets(): void
    {
        $source = <<<'MD'
            # Guide

            [a](#custom-id) [b](#inline) [c](#span) [d](#block) [e](#single) [f](#bare)

            <a id="custom-id"></a>

            Text <a name="inline"></a> and <span id="span">x</span>.

            <div class="x" ID="block">

            Content.

            </div>

            <p data-x='1' id='single'>y</p>

            <p id=bare>z</p>

            MD;

        self::assertSame([], self::anchors($source));
    }

    public function testNameOnlyCountsOnAnchorElements(): void
    {
        self::assertSame(['#field'], self::anchors("# T\n\n<input name=\"field\">\n\n[a](#field)\n"));
    }

    public function testCommentedOutAnchorIsNotATarget(): void
    {
        self::assertSame(['#gone'], self::anchors("# T\n\n<!-- <a id=\"gone\"></a> -->\n\n[a](#gone)\n"));
    }

    public function testHtmlAnchorsCanBeDisabled(): void
    {
        $options = new NoDeadAnchorOptions(htmlAnchors: false);

        self::assertSame(['#custom'], self::anchors("# T\n\n<a id=\"custom\"></a>\n\n[a](#custom)\n", $options));
    }

    public function testFragmentsWithATemplatePlaceholderAreSkipped(): void
    {
        $report = Markdown::github()->fromString("# Guide\n\n[a](#{{slug}}) [b](#\${id}) [c](#{%anchor%})\n")->lint(LintConfig::none()->withRule('no-dead-anchor'));

        self::assertTrue($report->isClean());
    }

    public function testHtmlLinksAreChecked(): void
    {
        $source = "# Guide\n\n<a href=\"#guide\">ok</a> <a href=\"#nope\">bad</a>\n\n<p>\n<a href='#gone'>bad</a> <a href=\"other.md#x\">skip</a>\n</p>\n";
        $messages = static fn(?NoDeadAnchorOptions $options): array => array_map(
            static fn($problem): string => $problem->message,
            Markdown::github()->fromString($source)->lint(LintConfig::none()->withRule('no-dead-anchor', options: $options))->problems,
        );

        self::assertSame(
            ['Link target "#nope" does not match any heading or HTML anchor.', 'Link target "#gone" does not match any heading or HTML anchor.'],
            $messages(null),
        );
        self::assertSame([], $messages(new NoDeadAnchorOptions(html: false)));
    }

    public function testTopAndEmptyFragmentAreAcceptedByDefault(): void
    {
        self::assertSame([], self::anchors("# T\n\n[top](#top) [empty](#)\n"));
    }

    public function testAllowListReplacesTheDefault(): void
    {
        $options = new NoDeadAnchorOptions(allow: ['generated', '#also']);

        self::assertSame(['#top'], self::anchors("# T\n\n[a](#top) [b](#generated) [c](#also)\n", $options));
    }

    public function testFragmentsIgnoreCaseByDefault(): void
    {
        $source = "# Guide\n\n## Foo Bar\n\n<a id=\"Mixed\"></a>\n\n[a](#Foo-Bar) [b](#mixed) [c](#TOP)\n";

        self::assertSame([], self::anchors($source));
        self::assertSame(['#Foo-Bar', '#mixed', '#TOP'], self::anchors($source, new NoDeadAnchorOptions(ignoreCase: false)));
    }

    public function testRegistryBuildsTheOptions(): void
    {
        $options = new RuleRegistry()->createOptions('no-dead-anchor', [
            'allow' => ['top', 'x'],
            'html-anchors' => false,
            'ignore-case' => false,
        ]);

        self::assertEquals(new NoDeadAnchorOptions(['top', 'x'], false, false), $options);
    }

    public function testAllowRejectsNonStrings(): void
    {
        $this->expectException(InvalidMarkdownArgumentException::class);

        new NoDeadAnchorOptions(allow: [1]);
    }

    /**
     * @return list<string>
     */
    private static function anchors(string $source, ?NoDeadAnchorOptions $options = null): array
    {
        $report = Markdown::github()
            ->fromString($source)
            ->lint(LintConfig::none()->withRule('no-dead-anchor', options: $options));

        $targets = [];

        foreach ($report->problems as $problem) {
            $link = substr($source, $problem->range->startOffset, $problem->range->endOffset - $problem->range->startOffset);
            $targets[] = substr($link, (int) strpos($link, '](') + 2, -1);
        }

        return $targets;
    }
}
