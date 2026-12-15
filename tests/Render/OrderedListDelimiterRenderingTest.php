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

use Alto\Markdown\Markdown;
use Alto\Markdown\Parser\ParseOptions;
use Alto\Markdown\Render\Block\ListPrinter;
use Alto\Markdown\Render\MarkdownRenderer;
use Alto\Markdown\Render\MarkdownStyle;
use Alto\Markdown\Render\RenderOptions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ListPrinter::class)]
#[CoversClass(MarkdownRenderer::class)]
final class OrderedListDelimiterRenderingTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideDelimiters(): iterable
    {
        yield 'period from parenthesis' => ['.', "3) a\n4) b\n"];
        yield 'parenthesis from period' => [')', "3. a\n4. b\n"];
    }

    #[DataProvider('provideDelimiters')]
    public function testNormalizedMarkdownUsesTheConfiguredDelimiter(string $delimiter, string $source): void
    {
        $options = new RenderOptions(style: new MarkdownStyle(orderedListDelimiter: $delimiter));
        $document = Markdown::github()->fromString($source);

        $markdown = $document->toMarkdown($options);

        self::assertSame("3{$delimiter} a\n4{$delimiter} b\n", $markdown);
        self::assertSame($document->toHtml(), Markdown::github()->fromString($markdown)->toHtml());
    }

    #[DataProvider('provideDelimiters')]
    public function testDeepListsUseTheConfiguredDelimiter(string $delimiter, string $source): void
    {
        $depth = MarkdownRenderer::STACK_LIMIT + 5;
        $prefix = str_repeat('> ', $depth);
        $options = new RenderOptions(style: new MarkdownStyle(orderedListDelimiter: $delimiter));
        $document = Markdown::github()->fromString(
            $prefix . str_replace("\n", "\n" . $prefix, rtrim($source, "\n")) . "\n",
            new ParseOptions()->withUnboundedNestingDepth(),
        );

        $markdown = $document->toMarkdown($options);

        self::assertStringContainsString("> 3{$delimiter} a\n", $markdown);
        self::assertStringContainsString("> 4{$delimiter} b\n", $markdown);
    }
}
