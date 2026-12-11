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
use Alto\Markdown\Lint\Options\RequireCodeBlockLanguageOptions;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\TestCase;

final class CodeBlockLanguageFixTest extends TestCase
{
    public function testMissingLanguageIsReportedWithoutFixByDefault(): void
    {
        $source = "```\necho hi\n```\n";
        $config = LintConfig::none()->withRule('require-code-block-language');
        $report = Markdown::github()->fromString($source)->lint($config);

        self::assertCount(1, $report->problems);
        self::assertNull($report->problems[0]->fix);
        self::assertSame($source, Markdown::github()->fromString($source)->fix($config)->toMarkdown());
    }

    public function testConfiguredLanguageIsWrittenInsideListsAndBlockQuotes(): void
    {
        $source = "- item\n\n  ```\n  x\n  ```\n\n> ~~~\n> y\n> ~~~\n";
        $config = LintConfig::none()->withRule('require-code-block-language', options: new RequireCodeBlockLanguageOptions('text'));
        $fixed = Markdown::github()->fromString($source)->fix($config)->toMarkdown();

        self::assertSame("- item\n\n  ```text\n  x\n  ```\n\n> ~~~text\n> y\n> ~~~\n", $fixed);
        self::assertTrue(Markdown::github()->fromString($fixed)->lint($config)->isClean());
        self::assertSame($fixed, Markdown::github()->fromString($fixed)->fix($config)->toMarkdown());
    }

    public function testPreferFencedWritesNoLanguageByDefault(): void
    {
        $config = LintConfig::none()->withRule('prefer-fenced-code-blocks')->withRule('require-code-block-language');
        $fixed = Markdown::github()->fromString("Run:\n\n    composer install\n")->fix($config)->toMarkdown();

        self::assertSame("Run:\n\n```\ncomposer install\n```\n", $fixed);
    }

    public function testPreferFencedWritesTheConfiguredLanguage(): void
    {
        $config = LintConfig::none()
            ->withRule('prefer-fenced-code-blocks')
            ->withRule('require-code-block-language', options: new RequireCodeBlockLanguageOptions('bash'));
        $fixed = Markdown::github()->fromString("Run:\n\n    composer install\n")->fix($config)->toMarkdown();

        self::assertSame("Run:\n\n```bash\ncomposer install\n```\n", $fixed);
        self::assertTrue(Markdown::github()->fromString($fixed)->lint($config)->isClean());
    }

    public function testPreferFencedIgnoresTheLanguageWhenTheOtherRuleIsDisabled(): void
    {
        $config = LintConfig::none()
            ->withRule('prefer-fenced-code-blocks')
            ->withOptions('require-code-block-language', new RequireCodeBlockLanguageOptions('bash'));
        $fixed = Markdown::github()->fromString("Run:\n\n    composer install\n")->fix($config)->toMarkdown();

        self::assertSame("Run:\n\n```\ncomposer install\n```\n", $fixed);
    }
}
