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
use Alto\Markdown\Extension\FrontMatter\CallbackFrontMatterDecoder;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\SingleH1Options;
use Alto\Markdown\Lint\RuleRegistry;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SingleH1RuleTest extends TestCase
{
    /**
     * @return iterable<string, array{string, int, ?SingleH1Options}>
     */
    public static function documents(): iterable
    {
        yield 'one heading' => ["# A\n\n## B\n", 0, null];
        yield 'two headings' => ["# A\n\n# B\n", 1, null];
        yield 'empty heading before' => ["#\n\n# A\n", 0, null];
        yield 'empty heading after' => ["# A\n\n#\n", 0, null];
        yield 'front matter title and a heading' => ["---\ntitle: Hello\n---\n\n# A\n", 1, null];
        yield 'front matter title only' => ["---\ntitle: Hello\n---\n\n## A\n", 0, null];
        yield 'empty front matter title' => ["---\ntitle: \"\"\n---\n\n# A\n", 0, null];
        yield 'front matter title ignored' => ["---\ntitle: Hello\n---\n\n# A\n", 0, new SingleH1Options(frontMatterTitle: null)];
        yield 'other front matter key' => ["---\nname: Hello\n---\n\n# A\n", 1, new SingleH1Options(frontMatterTitle: 'name')];
        yield 'decoder' => ["---\ntitle: Hello\n---\n\n# A\n", 0, new SingleH1Options(frontMatterDecoder: new CallbackFrontMatterDecoder(static fn(): array => ['title' => '']))];
    }

    #[DataProvider('documents')]
    public function testSingleH1(string $source, int $problems, ?SingleH1Options $options): void
    {
        $report = Markdown::github()->fromString($source)->lint(LintConfig::none()->withRule('single-h1', options: $options));

        self::assertCount($problems, $report->problems);
    }

    public function testFrontMatterTitleIsNamedInTheMessage(): void
    {
        $report = Markdown::github()->fromString("---\ntitle: Hello\n---\n\n# A\n")->lint(LintConfig::none()->withRule('single-h1'));

        self::assertStringContainsString('front matter title', $report->problems[0]->message);
    }

    public function testRequireTitleRejectsAnEmptyHeading(): void
    {
        $report = Markdown::github()->fromString("#\n\nText.\n")->lint(LintConfig::none()->withRule('require-title'));

        self::assertCount(1, $report->problems);
    }

    public function testRegistryBuildsTheOptions(): void
    {
        self::assertEquals(new SingleH1Options('name'), new RuleRegistry()->createOptions('single-h1', ['front-matter-title' => 'name']));
    }

    public function testInvalidKeyIsRejected(): void
    {
        $this->expectException(InvalidMarkdownArgumentException::class);

        new SingleH1Options('bad key');
    }
}
