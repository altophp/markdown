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

namespace Alto\Markdown\Tests\Extension;

use Alto\Markdown\Extension\Tabs\TabsExtension;
use Alto\Markdown\Extension\Tabs\TabsGroupOutput;
use Alto\Markdown\Extension\Tabs\TabsGroupParser;
use Alto\Markdown\Extension\Tabs\TabsSyntax;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(TabsGroupParser::class)]
#[CoversClass(TabsGroupOutput::class)]
#[CoversClass(TabsSyntax::class)]
final class TabsInvalidTitleTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function provideInvalidFirstTitles(): iterable
    {
        yield 'empty title' => ['@tab'];
        yield 'blank quoted title' => ['@tab ""'];
        yield 'title over 256 bytes' => ['@tab ' . str_repeat('x', 257)];
    }

    #[DataProvider('provideInvalidFirstTitles')]
    public function testAnInvalidFirstTitleLeavesTheGroupAsWritten(string $tabLine): void
    {
        $factory = Markdown::github()->with(new TabsExtension());
        $source = "@tabs\n{$tabLine}\nAlpha.\n@tab Bravo\nBravo body.\n@endtabs\n";
        $expected = "<p>@tabs</p>\n<p>" . htmlspecialchars("{$tabLine}\nAlpha.\n@tab Bravo\nBravo body.\n@endtabs") . "</p>\n";

        self::assertSame($expected, $factory->toHtml($source));
        self::assertSame($expected, $factory->fromString($source)->toHtml());
        self::assertSame($source, $factory->fromString($source)->toMarkdown());
    }

    #[DataProvider('provideInvalidFirstTitles')]
    public function testAnInvalidNestedFirstTitleKeepsTheOuterPanel(string $tabLine): void
    {
        $factory = Markdown::github()->with(new TabsExtension());
        $source = "@tabs\n@tab Outer\n@@tabs\n@{$tabLine}\nInner body.\n@@endtabs\n@endtabs\n";
        $html = $factory->toHtml($source);

        self::assertStringContainsString('>Outer</a>', $html);
        self::assertStringContainsString('<p>@@tabs</p>', $html);
        self::assertStringContainsString('Inner body.', $html);
    }

    public function testALaterInvalidTitleStaysInThePreviousPanel(): void
    {
        $factory = Markdown::github()->with(new TabsExtension());
        $html = $factory->toHtml("@tabs\n@tab A\nAlpha.\n@tab\nBravo.\n@endtabs\n");

        self::assertStringContainsString("<p>Alpha.\n@tab\nBravo.</p>", $html);
    }
}
