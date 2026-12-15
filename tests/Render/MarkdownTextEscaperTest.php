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

use Alto\Markdown\Builder\ParsedMarkdownBuilder;
use Alto\Markdown\Builder\ParsedMarkdownFragmentBuilder;
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\InlineRenderer;
use Alto\Markdown\Render\MarkdownTextEscaper;
use Alto\Markdown\Render\RenderOptions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(MarkdownTextEscaper::class)]
#[CoversClass(InlineRenderer::class)]
#[CoversClass(ParsedMarkdownBuilder::class)]
#[CoversClass(ParsedMarkdownFragmentBuilder::class)]
final class MarkdownTextEscaperTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideBuilderText(): iterable
    {
        yield 'period' => ['Changes for the next version.', "Changes for the next version.\n"];
        yield 'comma' => ['One, two, three', "One, two, three\n"];
        yield 'leading ordered marker' => ['1. Not a list, *x*', "1\\. Not a list, \\*x\\*\n"];
        yield 'leading parenthesis marker' => ['2) Not a list', "2\\) Not a list\n"];
        yield 'leading bullet' => ['- Not a list', "\\- Not a list\n"];
        yield 'leading heading marker' => ['# Not a heading', "\\# Not a heading\n"];
        yield 'leading quote marker' => ['> Not a quote', "\\> Not a quote\n"];
        yield 'number without marker' => ['2026 was a year.', "2026 was a year.\n"];
        yield 'dash inside text' => ['A well-known -5 value', "A well-known -5 value\n"];
        yield 'intraword underscore' => ['snake_case and _emphasis_', "snake_case and \\_emphasis\\_\n"];
        yield 'link and code syntax' => ['[label](url) `code`', "\\[label\\](url) \\`code\\`\n"];
        yield 'entity and tag' => ['AT&T &amp; <br> a < b', "AT&T \\&amp; \\<br> a < b\n"];
        yield 'backslash' => ['C:\\path \\*', "C:\\path \\\\\\*\n"];
        yield 'extended autolink' => ['Visit www.example.com', "Visit www\\.example.com\n"];
        yield 'second line marker' => ["First line\n1. second", "First line\n1\\. second\n"];
        yield 'setext underline' => ["Title\n---", "Title\n\\---\n"];
    }

    #[DataProvider('provideBuilderText')]
    public function testBuilderEscapesOnlySyntax(string $text, string $expected): void
    {
        $factory = Markdown::github();
        $markdown = $factory->builder()->paragraph($text)->toMarkdown();

        self::assertSame($expected, $markdown);
        self::assertSame($factory->toHtml(self::escapeAll($text)), $factory->toHtml($markdown));
        self::assertSame($expected, $factory->fragment()->paragraph($text)->toFragment()->toMarkdown());
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideNormalizedSource(): iterable
    {
        yield 'final period' => ["Press Ctrl.\n", "Press Ctrl.\n"];
        yield 'commas' => ["One, two, three.\n", "One, two, three.\n"];
        yield 'escaped ordered marker' => ["1\\. Not a list\n", "1\\. Not a list\n"];
        yield 'escaped marker on a later line' => ["Text\n1\\. not\n", "Text\n1\\. not\n"];
        yield 'escaped emphasis' => ["\\*x\\* and \\_y\\_\n", "\\*x\\* and \\_y\\_\n"];
        yield 'escaped closing heading sequence' => ["# Title \\#\n", "# Title \\#\n"];
        yield 'bang before a link' => ["Hi!\n\n\\![foo](/url)\n", "Hi!\n\n\\![foo](/url)\n"];
        yield 'parenthesis in a destination' => ["[a](<my_(url>)\n", "[a](my_\\(url)\n"];
        yield 'escaped autolink' => ["www\\.example.com and a\\@b.com\n", "www\\.example.com and a\\@b.com\n"];
    }

    #[DataProvider('provideNormalizedSource')]
    public function testNormalizedMarkdownEscapesOnlySyntax(string $source, string $expected): void
    {
        $factory = Markdown::github();
        $document = $factory->fromString($source);
        $markdown = $document->toMarkdown(new RenderOptions());

        self::assertSame($expected, $markdown);
        self::assertSame($document->toHtml(), $factory->fromString($markdown)->toHtml());
    }

    public function testCommonMarkKeepsTildesThatStartNoFence(): void
    {
        $document = Markdown::commonmark()->fromString("~~gone~~\n\n\\~~~ fence\n");

        self::assertSame("~~gone~~\n\n\\~~~ fence\n", $document->toMarkdown(new RenderOptions()));
    }

    private static function escapeAll(string $text): string
    {
        return (string) preg_replace('/[!-\/:-@\[-`{-~]/', '\\\\$0', $text);
    }
}
