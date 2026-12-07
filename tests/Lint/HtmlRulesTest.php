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

use Alto\Markdown\Exception\InvalidMarkdownArgumentException;
use Alto\Markdown\Lint\Html\HtmlTags;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\NoInlineHtmlOptions;
use Alto\Markdown\Lint\Options\RequireImageAltOptions;
use Alto\Markdown\Lint\RuleRegistry;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\TestCase;

final class HtmlRulesTest extends TestCase
{
    public function testNoInlineHtmlReportsOpeningTagsOfInlineHtmlAndBlocks(): void
    {
        $markdown = <<<'MD'
            Press <b>Save</b>, <BR> <kbd>Ctrl</kbd> <!-- <i>x</i> --> `<code>`

            <div align="center">
              <img src="logo.png" alt="Logo">
              <p>Text</p>
            </div>

            <!-- <span>comment</span> -->

            ```html
            <section></section>
            ```
            MD;

        self::assertSame(
            [['<b>', 'HTML element <b> is not allowed.'], ['<div align="center">', 'HTML element <div> is not allowed.'], ['<p>', 'HTML element <p> is not allowed.']],
            self::sourcesAndMessages($markdown, 'no-inline-html'),
        );
    }

    public function testNoInlineHtmlAllowedElements(): void
    {
        $options = new RuleRegistry()->createOptions('no-inline-html', ['allowed-elements' => ['B', 'div']]);

        self::assertSame(
            [['<br>', 'HTML element <br> is not allowed.']],
            self::sourcesAndMessages("<b>x</b> <br>\n\n<div>\n</div>\n", 'no-inline-html', $options),
        );

        $this->expectException(InvalidMarkdownArgumentException::class);

        new NoInlineHtmlOptions([1]);
    }

    public function testRequireImageAltChecksHtmlImages(): void
    {
        $markdown = <<<'MD'
            ![](a.png) <img src="b.png"> <img src="c.png" alt=" "> <img src="d.png" alt="D"> <img src="e.png" aria-hidden="true">

            <p align="center">
              <img src="f.png">
              <!-- <img src="g.png"> -->
            </p>
            MD;

        self::assertSame(
            [
                ['![](a.png)', 'Image must have alternative text.'],
                ['<img src="b.png">', 'Image must have alternative text.'],
                ['<img src="c.png" alt=" ">', 'Image must have alternative text.'],
                ['<img src="f.png">', 'Image must have alternative text.'],
            ],
            self::sourcesAndMessages($markdown, 'require-image-alt'),
        );
        self::assertSame(
            [['![](a.png)', 'Image must have alternative text.']],
            self::sourcesAndMessages($markdown, 'require-image-alt', new RequireImageAltOptions(html: false)),
        );
    }

    public function testHtmlTagsReadAttributes(): void
    {
        $tags = HtmlTags::scan("<A HREF='x.md' title=\"&amp;\" hidden href=\"y.md\"><!-- <b> --><i\nclass=x>", 10);

        self::assertSame(['a', 'i'], array_map(static fn($tag): string => $tag->name, $tags));
        self::assertSame(['href' => 'x.md', 'title' => '&', 'hidden' => ''], $tags[0]->attributes);
        self::assertSame('x', $tags[1]->attribute('class'));
        self::assertNull($tags[1]->attribute('id'));
        self::assertSame(10, $tags[0]->range->startOffset);
        self::assertSame([], HtmlTags::scan('no tags'));
        self::assertSame([], HtmlTags::scan('<!-- <b> unclosed'));
    }

    /**
     * @return list<array{string, string}>
     */
    private static function sourcesAndMessages(string $markdown, string $rule, ?LintRuleOptions $options = null): array
    {
        $problems = Markdown::github()->fromString($markdown)->lint((new LintConfig())->withRule($rule, options: $options))->problems;

        return array_map(
            static fn(LintProblem $problem): array => [
                substr($markdown, $problem->range->startOffset, $problem->range->endOffset - $problem->range->startOffset),
                $problem->message,
            ],
            $problems,
        );
    }
}
