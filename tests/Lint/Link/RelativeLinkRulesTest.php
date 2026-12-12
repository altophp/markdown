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

namespace Alto\Markdown\Tests\Lint\Link;

use Alto\Markdown\Exception\InvalidMarkdownArgumentException;
use Alto\Markdown\Lint\Link\FilesystemLinkTargetResolver;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Linter;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\LintSeverity;
use Alto\Markdown\Lint\Options\NoDeadRelativeLinksOptions;
use Alto\Markdown\Lint\Options\NoMissingImagesOptions;
use Alto\Markdown\Lint\RuleRegistry;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\TestCase;

final class RelativeLinkRulesTest extends TestCase
{
    use LinkFixture;

    private const array FILES = [
        'README.md' => "# Project\n",
        'docs/guide.md' => "# Guide\n",
        'docs/Upper.md' => "# Upper\n",
        'docs/my file.md' => "# Spaces\n",
        'docs/page' => "plain\n",
        'docs/img/logo.png' => 'png',
        'src/' => '',
    ];

    public function testExistingTargetsPass(): void
    {
        $source = <<<'MD'
            [a](guide.md) [b](./guide.md#guide) [c](../README.md?plain=1) [d](my%20file.md)
            [e](<my file.md>) [f](../src/) [g](../src) [h](page) [i](guide) [j](img/logo.png)
            [k](#local) [l](https://example.com/x.md) [m](mailto:a@example.com) [n](//cdn.example.com/x)
            [o](/absolute.md) [p](../../outside.md) [q](?tab=1) [r]() [s](C:/x.md)
            [t](${BUG_URL}) [u](<{{ path }}/x.md>) [v](%7B%25%20url%20%25%7D) [w](guide.md#${id})

            ![logo](img/logo.png) ![remote](https://example.com/missing.png) ![root](/missing.png)
            MD;

        self::assertSame([], $this->problems($source));
    }

    public function testMissingTargetsAreReported(): void
    {
        $source = <<<'MD'
            [a](gide.md) [b](missing/dir/) [c](../READ%20ME.md#x) [d](upper.md) [e](guide.md/) [ref]

            ![logo](img/logo.svg) ![dir](img) ![slash](img/logo.png/)

            [ref]: ./nowhere.md
            MD;

        self::assertSame(
            [
                ['no-dead-relative-links', '[a](gide.md)', 'Link target "gide.md" does not exist.'],
                ['no-dead-relative-links', '[b](missing/dir/)', 'Link target "missing/dir/" does not exist.'],
                ['no-dead-relative-links', '[c](../READ%20ME.md#x)', 'Link target "../READ ME.md" does not exist.'],
                ['no-dead-relative-links', '[d](upper.md)', 'Link target "upper.md" does not exist.'],
                ['no-dead-relative-links', '[e](guide.md/)', 'Link target "guide.md/" is a file, not a directory.'],
                ['no-dead-relative-links', '[ref]', 'Link target "./nowhere.md" does not exist.'],
                ['no-missing-images', '![logo](img/logo.svg)', 'Image "img/logo.svg" does not exist.'],
                ['no-missing-images', '![dir](img)', 'Image "img" does not exist.'],
                ['no-missing-images', '![slash](img/logo.png/)', 'Image "img/logo.png/" does not exist.'],
            ],
            $this->problems($source),
        );
    }

    public function testNothingIsReportedWithoutAContext(): void
    {
        $document = Markdown::gfm()->fromString("[a](gide.md) ![b](x.png)\n");

        self::assertTrue($document->lint(self::config())->isClean());
    }

    public function testOptions(): void
    {
        $source = "[a](/docs/guide.md) [b](/nope.md) [c](../src) [e](generated/x.md) [f](guide)\n\n![g](/docs/img/logo.png) ![h](build/x.png)\n";
        $links = new NoDeadRelativeLinksOptions(root: '.', extensions: [], ignore: ['generated/*'], allowDirectories: false, caseSensitive: false);
        $images = new NoMissingImagesOptions(root: '.', ignore: ['build/**']);

        self::assertSame(
            [
                ['no-dead-relative-links', '[b](/nope.md)', 'Link target "/nope.md" does not exist.'],
                ['no-dead-relative-links', '[c](../src)', 'Link target "../src" is a directory.'],
                ['no-dead-relative-links', '[f](guide)', 'Link target "guide" does not exist.'],
            ],
            $this->problems($source, $links, $images),
        );
    }

    public function testRootOptionIsRelativeToTheProjectRoot(): void
    {
        $links = new NoDeadRelativeLinksOptions(root: 'docs');

        self::assertSame(
            [['no-dead-relative-links', '[b](/docs/guide.md)', 'Link target "/docs/guide.md" does not exist.']],
            $this->problems("[a](/guide.md) [b](/docs/guide.md)\n", $links),
        );
    }

    public function testHtmlLinksAndImagesAreChecked(): void
    {
        $source = <<<'MD'
            Inline <a href="guide.md">ok</a> <a href="gide.md">bad</a> <img src="img/logo.svg" alt="Logo"> <a name="x">

            <p align="center">
              <a href="https://example.com"><img src="img/logo.png" alt="Logo"></a>
              <a href="nope.md#x">bad</a>
              <!-- <a href="commented.md">x</a> -->
              <picture><source src="img/dark.png"><img src="img/logo.png" alt="Logo"></picture>
            </p>
            MD;

        self::assertSame(
            [
                ['no-dead-relative-links', '<a href="gide.md">', 'Link target "gide.md" does not exist.'],
                ['no-missing-images', '<img src="img/logo.svg" alt="Logo">', 'Image "img/logo.svg" does not exist.'],
                ['no-dead-relative-links', '<a href="nope.md#x">', 'Link target "nope.md" does not exist.'],
                ['no-missing-images', '<source src="img/dark.png">', 'Image "img/dark.png" does not exist.'],
            ],
            $this->problems($source),
        );
        self::assertSame(
            [],
            $this->problems($source, new NoDeadRelativeLinksOptions(html: false), new NoMissingImagesOptions(html: false)),
        );
    }

    public function testMetadataAndOptionSchema(): void
    {
        $registry = new RuleRegistry();

        foreach (['no-dead-relative-links', 'no-missing-images'] as $id) {
            $metadata = $registry->metadataFor($id);
            self::assertNotNull($metadata);
            self::assertTrue($metadata->crossFile);
            self::assertTrue($metadata->recommended);
            self::assertSame(LintSeverity::Error, $metadata->defaultSeverity);
        }

        self::assertFalse($registry->metadataFor('no-dead-anchor')?->crossFile);
        self::assertSame(
            ['root', 'extensions', 'ignore', 'allow-directories', 'case-sensitive', 'html'],
            array_map(static fn($option): string => $option->name, $registry->metadataFor('no-dead-relative-links')->options ?? []),
        );

        $options = $registry->createOptions('no-dead-relative-links', ['root' => '.', 'extensions' => ['.mdx'], 'ignore' => ['x/*']]);
        self::assertInstanceOf(NoDeadRelativeLinksOptions::class, $options);
        self::assertSame(['mdx'], $options->extensions);

        $this->expectException(InvalidMarkdownArgumentException::class);
        new NoMissingImagesOptions(ignore: [1]);
    }

    /**
     * @return list<array{string, string, string}>
     */
    private function problems(string $source, ?LintRuleOptions $links = null, ?LintRuleOptions $images = null): array
    {
        $root = $this->project(self::FILES);
        $document = Markdown::gfm()->fromString($source);
        $context = new FilesystemLinkTargetResolver($root)->context($root . '/docs/index.md');
        $report = new Linter(self::config($links, $images))->lint($document, $context);
        $problems = [];

        foreach ($report as $problem) {
            $problems[] = [
                $problem->ruleId,
                substr($source, $problem->range->startOffset, $problem->range->endOffset - $problem->range->startOffset),
                $problem->message,
            ];
        }

        return $problems;
    }

    private static function config(?LintRuleOptions $links = null, ?LintRuleOptions $images = null): LintConfig
    {
        return LintConfig::none()
            ->withRule('no-dead-relative-links', options: $links)
            ->withRule('no-missing-images', options: $images);
    }
}
