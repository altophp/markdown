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

use Alto\Markdown\Extension\Highlight\HighlightExtension;
use Alto\Markdown\Extension\PairedDelimiter\PairedDelimiterExtension;
use Alto\Markdown\Extension\PairedDelimiter\PairedDelimiterParser;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(PairedDelimiterParser::class)]
final class PairedDelimiterFlankingTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideSources(): iterable
    {
        yield 'whitespace only' => ['a ++ ++ b', '<p>a ++ ++ b</p>'];
        yield 'leading whitespace' => ['++ a++', '<p>++ a++</p>'];
        yield 'trailing whitespace' => ['++a ++', '<p>++a ++</p>'];
        yield 'trailing whitespace then a closer' => ['++a ++b++', '<p><ins>a ++b</ins></p>'];
        yield 'flanked content' => ['++a b++', '<p><ins>a b</ins></p>'];
        yield 'tab inside' => ["++\t++", "<p>++\t++</p>"];
    }

    #[DataProvider('provideSources')]
    public function testPairedDelimitersFollowTheHighlightFlankingRules(string $source, string $expected): void
    {
        $factory = Markdown::commonmark()->with(new PairedDelimiterExtension('inserted', '++', '++', 'ins'));

        self::assertSame($expected . "\n", $factory->toHtml($source));
        self::assertSame($expected . "\n", $factory->fromString($source)->toHtml());

        $highlight = Markdown::commonmark()->with(new HighlightExtension());
        self::assertSame(
            str_replace(['++', '<ins>', '</ins>'], ['==', '<mark>', '</mark>'], $expected) . "\n",
            $highlight->toHtml(str_replace('++', '==', $source)),
        );
    }

    public function testDistinctDelimitersRejectWhitespaceEdges(): void
    {
        $factory = Markdown::commonmark()->with(new PairedDelimiterExtension('ref', '{{', '}}', 'span'));

        self::assertSame("<p>{{ x }}</p>\n", $factory->toHtml('{{ x }}'));
        self::assertSame("<p><span>x</span></p>\n", $factory->toHtml('{{x}}'));
    }
}
