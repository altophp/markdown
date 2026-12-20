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
use Alto\Markdown\Render\Block\LinkReferenceDefinitionPrinter;
use Alto\Markdown\Render\RenderOptions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(LinkReferenceDefinitionPrinter::class)]
final class LinkReferenceDefinitionPrinterTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideDefinitions(): iterable
    {
        yield 'destination only' => ["[Guide][]\n\n[Guide]: /guide\n", "[Guide](/guide)\n\n[Guide]: /guide\n"];
        yield 'double quoted title' => ["[a]\n\n[a]: /url \"Title\"\n", "[a](/url \"Title\")\n\n[a]: /url \"Title\"\n"];
        yield 'single quoted title' => ["Text\n\n[a]: /url 'Say \"hi\"'\n", "Text\n\n[a]: /url \"Say \\\"hi\\\"\"\n"];
        yield 'parenthesized title' => ["Text\n\n[a]: /url (Title)\n", "Text\n\n[a]: /url \"Title\"\n"];
        yield 'angle destination with a space' => ["Text\n\n[a]: <my file.md>\n", "Text\n\n[a]: <my file.md>\n"];
        yield 'empty destination' => ["Text\n\n[a]: <>\n", "Text\n\n[a]: <>\n"];
        yield 'unbalanced parenthesis' => ["Text\n\n[a]: <a)b>\n", "Text\n\n[a]: <a)b>\n"];
        yield 'balanced parentheses' => ["Text\n\n[a]: /wiki/Foo_(bar)\n", "Text\n\n[a]: /wiki/Foo_(bar)\n"];
        yield 'escaped parenthesis' => ["Text\n\n[a]: /a\\(b\n", "Text\n\n[a]: /a\\(b\n"];
        yield 'escaped quote in the title' => ["Text\n\n[a]: /url \"Say \\\"hi\\\"\"\n", "Text\n\n[a]: /url \"Say \\\"hi\\\"\"\n"];
        yield 'multi-line definition' => ["Text\n\n[a]:\n  /url\n  \"Title\"\n", "Text\n\n[a]: /url \"Title\"\n"];
        yield 'indented definition' => ["Text\n\n   [A  b]: /url\n", "Text\n\n[A  b]: /url\n"];
        yield 'escaped label' => ["Text\n\n[a\\]b]: /url\n", "Text\n\n[a\\]b]: /url\n"];
        yield 'comment idiom' => ["[//]: # (A comment)\n\nText\n", "[//]: # \"A comment\"\n\nText\n"];
        yield 'definitions before a paragraph' => ["[a]: /a\n[b]: /b\nText\n", "[a]: /a\n\n[b]: /b\n\nText\n"];
    }

    #[DataProvider('provideDefinitions')]
    public function testNormalizedMarkdownPrintsDefinitions(string $source, string $expected): void
    {
        $factory = Markdown::github();
        $document = $factory->fromString($source);

        $markdown = $document->toMarkdown(new RenderOptions());

        self::assertSame($expected, $markdown);
        self::assertSame($document->toHtml(), $factory->fromString($markdown)->toHtml());
    }
}
