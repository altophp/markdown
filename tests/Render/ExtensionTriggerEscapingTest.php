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

use Alto\Markdown\Extension\Highlight\HighlightExtension;
use Alto\Markdown\Extension\PairedDelimiter\PairedDelimiterExtension;
use Alto\Markdown\Extension\SmartPunctuation\SmartPunctuationExtension;
use Alto\Markdown\Markdown;
use Alto\Markdown\MarkdownFactory;
use Alto\Markdown\Parser\Inline\PublicInlineParserAdapter;
use Alto\Markdown\Render\MarkdownTextEscaper;
use Alto\Markdown\Render\RenderOptions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(MarkdownTextEscaper::class)]
#[CoversClass(PublicInlineParserAdapter::class)]
final class ExtensionTriggerEscapingTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideSmartPunctuation(): iterable
    {
        yield 'final period' => ["It is ready now.\n", "It is ready now.\n"];
        yield 'escaped ellipsis' => ["Wait\\... here.\n", "Wait\\... here.\n"];
        yield 'escaped spaced ellipsis' => ["Wait\\. . . here.\n", "Wait\\. . . here.\n"];
        yield 'escaped dashes' => ["a\\-- b, a - b\n", "a\\-- b, a - b\n"];
        yield 'escaped quotes' => ["Say \\\"hi\\\" and it\\'s\n", "Say \\\"hi\\\" and it\\'s\n"];
        yield 'smart punctuation stays' => ["\"Hi,\" she said... It's -- now.\n", "\"Hi,\" she said... It's -- now.\n"];
    }

    #[DataProvider('provideSmartPunctuation')]
    public function testSmartPunctuationTriggersEscapeOnlyWhereTheyTransform(string $source, string $expected): void
    {
        $this->assertNormalized(Markdown::github()->with(new SmartPunctuationExtension()), $source, $expected);
    }

    public function testOtherExtensionTriggersEscapeOnlyWhereTheyTransform(): void
    {
        $this->assertNormalized(
            Markdown::github()->with(new HighlightExtension(), new PairedDelimiterExtension('inserted', '++', '++', 'ins')),
            "a = b, c + d, \\==x== and \\++y++\n",
            "a = b, c + d, \\==x== and \\++y++\n",
        );
    }

    private function assertNormalized(MarkdownFactory $factory, string $source, string $expected): void
    {
        $document = $factory->fromString($source);
        $markdown = $document->toMarkdown(new RenderOptions());

        self::assertSame($expected, $markdown);
        self::assertSame($document->toHtml(), $factory->fromString($markdown)->toHtml());
    }
}
