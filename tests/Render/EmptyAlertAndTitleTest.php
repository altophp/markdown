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

namespace Alto\Markdown\Tests\Render;

use Alto\Markdown\Extension\CodeBlockTitle\CodeBlockTitleDecorator;
use Alto\Markdown\Extension\CodeBlockTitle\CodeBlockTitleExtension;
use Alto\Markdown\Markdown;
use Alto\Markdown\Parser\BlockParser;
use Alto\Markdown\Render\RenderOptions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(BlockParser::class)]
#[CoversClass(CodeBlockTitleDecorator::class)]
final class EmptyAlertAndTitleTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideAlerts(): iterable
    {
        yield 'empty alert' => [
            "> [!NOTE]\n",
            "<div class=\"markdown-alert markdown-alert-note\">\n<p class=\"markdown-alert-title\">Note</p>\n</div>\n",
        ];
        yield 'blank line before the body' => [
            "> [!TIP]\n>\n> Body\n",
            "<div class=\"markdown-alert markdown-alert-tip\">\n<p class=\"markdown-alert-title\">Tip</p>\n<p>Body</p>\n</div>\n",
        ];
        yield 'body on the next line' => [
            "> [!WARNING]\n> Body\n",
            "<div class=\"markdown-alert markdown-alert-warning\">\n<p class=\"markdown-alert-title\">Warning</p>\n<p>Body</p>\n</div>\n",
        ];
    }

    #[DataProvider('provideAlerts')]
    public function testAlertsRenderNoEmptyParagraph(string $source, string $expected): void
    {
        $factory = Markdown::github();
        $document = $factory->fromString($source);

        self::assertSame($expected, $factory->toHtml($source));
        self::assertSame($expected, $document->toHtml());
        self::assertSame($expected, $factory->toHtml($document->toMarkdown(new RenderOptions())));
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function provideEmptyTitles(): iterable
    {
        yield 'empty quoted title' => ['php title=""'];
        yield 'blank quoted title' => ['php title="  "'];
        yield 'empty filename' => ["php filename=''"];
    }

    #[DataProvider('provideEmptyTitles')]
    public function testAnEmptyCodeBlockTitleRendersNoCaption(string $info): void
    {
        $factory = Markdown::github()->with(new CodeBlockTitleExtension());
        $source = "```{$info}\necho 1;\n```\n";

        self::assertSame("<pre><code class=\"language-php\">echo 1;\n</code></pre>\n", $factory->toHtml($source));
        self::assertSame("<pre><code class=\"language-php\">echo 1;\n</code></pre>\n", $factory->fromString($source)->toHtml());
    }
}
