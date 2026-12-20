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
use Alto\Markdown\Render\HtmlPolicy;
use Alto\Markdown\Render\RenderOptions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(HtmlPolicy::class)]
final class HtmlPolicyAllowsUrlTest extends TestCase
{
    /**
     * @return iterable<string, array{HtmlPolicy, bool}>
     */
    public static function providePolicies(): iterable
    {
        yield 'safe' => [HtmlPolicy::safe(), false];
        yield 'curated' => [HtmlPolicy::curated(), false];
        yield 'spec' => [HtmlPolicy::spec(), true];
    }

    #[DataProvider('providePolicies')]
    public function testAllowsUrlAnswersWhatTheRendererDoes(HtmlPolicy $policy, bool $allowed): void
    {
        $url = 'javascript:alert(1)';
        $html = Markdown::github()->toHtml("[x]({$url})", renderOptions: new RenderOptions(htmlPolicy: $policy));

        self::assertSame($allowed, $policy->allowsUrl($url));
        self::assertSame($allowed, str_contains($html, 'href="' . $url . '"'));
        self::assertTrue($policy->allowsUrl('https://example.com'));
    }
}
