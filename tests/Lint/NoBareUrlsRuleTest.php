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

use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NoBareUrlsRuleTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function fixes(): iterable
    {
        yield 'scheme URL' => ["See https://example.com\n", "See <https://example.com>\n"];
        yield 'trailing punctuation stays outside' => ["See https://example.com/a.\n", "See <https://example.com/a>.\n"];
        yield 'unbalanced parenthesis stays outside' => ["(see https://example.com/a)\n", "(see <https://example.com/a>)\n"];
        yield 'www link keeps its text' => ["See www.example.com.\n", "See [www.example.com](http://www.example.com).\n"];
        yield 'www link with path and query' => ["See www.example.com/a?b=c#d, now\n", "See [www.example.com/a?b=c#d](http://www.example.com/a?b=c#d), now\n"];
        yield 'www link with markdown punctuation' => ["See www.example.com/*a*_b_[c]\n", "See [www.example.com/\\*a\\*\\_b\\_\\[c\\]](http://www.example.com/\\*a\\*\\_b\\_\\[c\\])\n"];
        yield 'www link with parentheses' => ["See www.example.com/a(b)\n", "See [www.example.com/a\\(b\\)](http://www.example.com/a\\(b\\))\n"];
        yield 'www link with an entity' => ["See www.example.com/?a&amp;b\n", "See [www.example.com/?a\\&amp;b](http://www.example.com/?a\\&amp;b)\n"];
        yield 'scheme URL with an entity' => ["See https://example.com/?a&amp;b\n", "See <https://example.com/?a&amp;b>\n"];
        yield 'email' => ["Write to x.y+z@example.com.\n", "Write to <x.y+z@example.com>.\n"];
        yield 'email outside CommonMark autolinks' => ["Write to x@my_host.example.com.\n", "Write to [x@my\\_host.example.com](mailto:x@my\\_host.example.com).\n"];
    }

    #[DataProvider('fixes')]
    public function testFixKeepsTheRenderedLink(string $source, string $expected): void
    {
        $config = LintConfig::none()->withRule('no-bare-urls');
        $fixed = Markdown::github()->fromString($source)->fix($config)->toMarkdown();

        self::assertSame($expected, $fixed);
        self::assertSame(
            Markdown::github()->fromString($source)->toHtml(),
            Markdown::github()->fromString($fixed)->toHtml(),
        );
        self::assertTrue(Markdown::github()->fromString($fixed)->lint($config)->isClean());
        self::assertSame($fixed, Markdown::github()->fromString($fixed)->fix($config)->toMarkdown());
    }

    #[DataProvider('fixes')]
    public function testFixedSourceIsALinkInCommonMark(string $source, string $expected): void
    {
        $html = Markdown::commonmark()->fromString($expected)->toHtml();

        self::assertStringContainsString('<a href=', $html);
    }

    public function testCommonMarkProfileHasNoBareUrlToReport(): void
    {
        $report = Markdown::commonmark()
            ->fromString("See https://example.com and www.example.com\n")
            ->lint(LintConfig::none()->withRule('no-bare-urls'));

        self::assertTrue($report->isClean());
    }
}
