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

namespace Alto\Markdown\Tests\Document;

use Alto\Markdown\Document\Handle\CodeBlockHandle;
use Alto\Markdown\Markdown;
use Alto\Markdown\Operation\ReplaceCodeBlockContentOperation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(ReplaceCodeBlockContentOperation::class)]
#[CoversClass(CodeBlockHandle::class)]
final class ReplaceCodeFenceTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideCode(): iterable
    {
        yield 'three backticks' => ["```php\na\n```\n", "x\n```\ny\n", "````php\nx\n```\ny\n````\n"];
        yield 'five backticks' => ["```\na\n```\n", "`````\n", "``````\n`````\n``````\n"];
        yield 'tildes only' => ["```\na\n```\n", "~~~\n", "```\n~~~\n```\n"];
        yield 'followed by a blank line' => ["```\na\n```\n\nPara.\n", "```\n", "````\n```\n````\n\nPara.\n"];
        yield 'indented code followed by a blank line' => ["    a\n\nPara.\n", "b\n", "```\nb\n```\n\nPara.\n"];
        yield 'indented code' => ["    a\n", "```\n", "````\n```\n````\n"];
        yield 'in a block quote' => ["> ```\n> a\n> ```\n", "x\n\n```\n", "> ````\n> x\n>\n> ```\n> ````\n"];
        yield 'in a list item' => ["- item\n\n  ```php\n  a\n  ```\n", "```\n", "- item\n\n  ````php\n  ```\n  ````\n"];
        yield 'language with a backtick' => ["~~~a`b\nx\n~~~\n", "~~~~\n", "~~~~~a`b\n~~~~\n~~~~~\n"];
    }

    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideLineEndings(): iterable
    {
        yield 'crlf fenced' => ["# T\r\n\r\n```php\r\na\r\n```\r\n\r\nEnd.\r\n", "x\n```\ny\n", "# T\r\n\r\n````php\r\nx\r\n```\r\ny\r\n````\r\n\r\nEnd.\r\n"];
        yield 'crlf code in a crlf file' => ["```\r\na\r\n```\r\n", "x\r\ny\r\n", "```\r\nx\r\ny\r\n```\r\n"];
        yield 'crlf indented in a block quote' => ["> ```\r\n> a\r\n> ```\r\n", "x\n\ny\n", "> ```\r\n> x\r\n>\r\n> y\r\n> ```\r\n"];
        yield 'cr only' => ["```\ra\r```\r", "x\n", "```\rx\r```\r"];
        yield 'lf file with crlf code' => ["```\na\n```\n", "x\r\ny\r\n", "```\nx\ny\n```\n"];
        yield 'crlf indented code' => ["    a\r\n\r\nEnd.\r\n", "x\n", "```\r\nx\r\n```\r\n\r\nEnd.\r\n"];
    }

    #[DataProvider('provideLineEndings')]
    public function testReplaceCodeUsesTheDominantLineEnding(string $source, string $code, string $expected): void
    {
        $document = Markdown::github()->fromString($source);
        $document->codeBlocks()->first()?->replaceCode($code);

        $markdown = $document->toMarkdown();
        self::assertSame($expected, $markdown);
        self::assertSame($document->toHtml(), Markdown::github()->fromString($markdown)->toHtml());
    }

    #[DataProvider('provideCode')]
    public function testReplaceCodeWidensTheFenceBeyondTheCode(string $source, string $code, string $expected): void
    {
        $document = Markdown::github()->fromString($source);
        $document->codeBlocks()->first()?->replaceCode($code);

        $markdown = $document->toMarkdown();
        self::assertSame($expected, $markdown);

        $reparsed = Markdown::github()->fromString($markdown);
        self::assertCount(1, $reparsed->codeBlocks());
        self::assertSame($code, $reparsed->codeBlocks()->first()?->code());
        self::assertSame($document->toHtml(), $reparsed->toHtml());
    }
}
