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

namespace Alto\Markdown\Tests;

use Alto\Markdown\Builder\MarkdownBuilder;
use Alto\Markdown\DocumentModel;
use Alto\Markdown\Exception\MarkdownExceptionInterface;
use Alto\Markdown\Extension\HeadingPermalink\HeadingPermalinkExtension;
use Alto\Markdown\Extension\HeadingPermalink\HeadingPermalinkPolicy;
use Alto\Markdown\Lint\Linter;
use Alto\Markdown\Markdown;
use Alto\Markdown\MarkdownDocument;
use Alto\Markdown\MarkdownFactory;
use Alto\Markdown\Node\NodeHandle;
use Alto\Markdown\Query\MarkdownQuery;
use Alto\Markdown\Render\HtmlPolicy;
use Alto\Markdown\Render\HtmlRenderer;
use Alto\Markdown\Render\Renderer;
use Alto\Markdown\Render\RenderOptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class PublicApiTest extends TestCase
{
    public function testDefaultFactoriesAreSharedPerProfile(): void
    {
        self::assertSame(Markdown::commonmark(), Markdown::commonmark());
        self::assertSame(Markdown::gfm(), Markdown::gfm());
        self::assertSame(Markdown::github(), Markdown::github());
        self::assertNotSame(Markdown::commonmark(), Markdown::gfm());
        self::assertNotSame(Markdown::github(), Markdown::gfm());
    }

    public function testCustomizationAndRenderOptionsStayLocal(): void
    {
        $custom = Markdown::github()->with(new HeadingPermalinkExtension(new HeadingPermalinkPolicy()));
        self::assertStringContainsString('href=', $custom->toHtml("# Title\n"));
        self::assertSame("<h1>Title</h1>\n", Markdown::github()->toHtml("# Title\n"));

        $options = new RenderOptions(htmlPolicy: HtmlPolicy::spec());
        self::assertStringContainsString('<b>', Markdown::github()->toHtml('<b>Title</b>', renderOptions: $options));
        self::assertStringNotContainsString('<b>', Markdown::github()->toHtml('<b>Title</b>'));
        self::assertStringNotContainsString('<b>', Markdown::github()->toInlineHtml('<b>Title</b>'));
    }

    /**
     * @param class-string $type
     */
    #[DataProvider('providePublicApiTypes')]
    public function testPublicApiTypeIsAnInterface(string $type): void
    {
        self::assertTrue((new \ReflectionClass($type))->isInterface());
    }

    /**
     * @return iterable<string, array{class-string}>
     */
    public static function providePublicApiTypes(): iterable
    {
        $types = [
            MarkdownFactory::class,
            MarkdownDocument::class,
            DocumentModel::class,
            MarkdownExceptionInterface::class,
            NodeHandle::class,
            MarkdownQuery::class,
            MarkdownBuilder::class,
            HtmlRenderer::class,
            Renderer::class,
        ];

        foreach ($types as $type) {
            yield $type => [$type];
        }
    }

    public function testLinterIsAPublicFinalService(): void
    {
        self::assertTrue((new \ReflectionClass(Linter::class))->isFinal());
    }
}
