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

use Alto\Markdown\Document\ParsedDocumentModel;
use Alto\Markdown\Markdown;
use Alto\Markdown\Parser\ParseOptions;
use Alto\Markdown\Render\Block\ListPrinter;
use Alto\Markdown\Render\MarkdownRenderer;
use Alto\Markdown\Render\MarkdownStyle;
use Alto\Markdown\Render\RenderContext;
use Alto\Markdown\Render\RenderOptions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ListPrinter::class)]
#[CoversClass(MarkdownRenderer::class)]
#[CoversClass(ParsedDocumentModel::class)]
#[CoversClass(RenderContext::class)]
final class AdjacentListRenderingTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideAdjacentLists(): iterable
    {
        yield 'ordered delimiters' => ["1. a\n2) b\n", "1. a\n\n2) b\n"];
        yield 'bullet markers' => ["- a\n* b\n", "- a\n\n* b\n"];
        yield 'three bullet lists' => ["* a\n- b\n+ c\n", "* a\n\n- b\n\n+ c\n"];
        yield 'style marker on the second list' => ["* a\n- b\n", "* a\n\n- b\n"];
        yield 'nested lists' => ["- x\n  1. a\n  2) b\n", "- x\n  1. a\n  2) b\n"];
        yield 'separated lists take the style' => ["* a\n\nText\n\n+ b\n", "- a\n\nText\n\n- b\n"];
        yield 'bullet next to ordered takes the style' => ["* a\n1) b\n", "- a\n\n1. b\n"];
    }

    #[DataProvider('provideAdjacentLists')]
    public function testAdjacentListsKeepTheirOwnMarkers(string $source, string $expected): void
    {
        $factory = Markdown::github();
        $document = $factory->fromString($source);

        $markdown = $document->toMarkdown(new RenderOptions());

        self::assertSame($expected, $markdown);
        self::assertSame($document->toHtml(), $factory->fromString($markdown)->toHtml());
        self::assertSame($document->query()->kind('list')->get()->count(), $factory->fromString($markdown)->query()->kind('list')->get()->count());
    }

    public function testDeepAdjacentListsKeepTheirOwnMarkers(): void
    {
        $prefix = str_repeat('> ', MarkdownRenderer::STACK_LIMIT + 5);
        $options = new RenderOptions(style: new MarkdownStyle(orderedListDelimiter: ')'));
        $document = Markdown::github()->fromString(
            $prefix . "1. a\n" . $prefix . "2) b\n",
            new ParseOptions()->withUnboundedNestingDepth(),
        );

        $markdown = $document->toMarkdown($options);

        self::assertStringContainsString("> 1. a\n", $markdown);
        self::assertStringContainsString("> 2) b\n", $markdown);
    }
}
