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
use Alto\Markdown\Lint\Options\RequireTitleOptions;
use Alto\Markdown\Lint\Rule\FrontMatterTitle;
use Alto\Markdown\Lint\Rule\RequireTitleRule;
use Alto\Markdown\Lint\RuleRegistry;
use Alto\Markdown\Markdown;
use Alto\Markdown\MarkdownFactory;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(RequireTitleRule::class)]
#[CoversClass(RequireTitleOptions::class)]
#[CoversClass(FrontMatterTitle::class)]
final class RequireTitleFrontMatterTest extends TestCase
{
    /**
     * The markdown-cli repro: the default gfm profile read the front matter
     * as a thematic break and a setext heading, then reported require-title.
     */
    public function testRecommendedRulesAcceptFrontMatterThenTitleUnderGfm(): void
    {
        $report = Markdown::gfm()
            ->fromString("---\ndescription: Hello\ntags: [a, b]\n---\n\n# Title\n")
            ->lint(LintConfig::recommended());

        self::assertTrue($report->isClean());
    }

    /**
     * @param callable(): MarkdownFactory $factory
     */
    #[DataProvider('provideFrontMatterTitles')]
    public function testFrontMatterTitleCountsAsTheTitle(callable $factory, string $source, bool $clean): void
    {
        $report = $factory()->fromString($source)->lint(LintConfig::none()->withRule('require-title'));

        self::assertSame($clean, $report->isClean());
    }

    /**
     * @return iterable<string, array{callable(): MarkdownFactory, string, bool}>
     */
    public static function provideFrontMatterTitles(): iterable
    {
        $gfm = Markdown::gfm(...);
        $github = Markdown::github(...);

        yield 'yaml title' => [$gfm, "---\ntitle: Hello\n---\n\nBody.\n", true];
        yield 'yaml title, github profile' => [$github, "---\ntitle: Hello\n---\n\nBody.\n", true];
        yield 'quoted yaml title' => [$gfm, "---\n\"title\": \"Hello\"\n---\n\nBody.\n", true];
        yield 'block scalar title' => [$gfm, "---\ntitle: >\n  Hello\n---\n\nBody.\n", true];
        yield 'toml title' => [$gfm, "+++\ntitle = \"Hello\"\n+++\n\nBody.\n", true];
        yield 'empty title' => [$gfm, "---\ntitle: \"\"\n---\n\nBody.\n", false];
        yield 'empty single-quoted title' => [$gfm, "---\ntitle: ''\n---\n\nBody.\n", false];
        yield 'null title' => [$gfm, "---\ntitle: ~\n---\n\nBody.\n", false];
        yield 'blank title with comment' => [$gfm, "---\ntitle: # todo\n---\n\nBody.\n", false];
        yield 'no title key' => [$gfm, "---\nlayout: page\n---\n\nBody.\n", false];
        yield 'nested title is not the title' => [$gfm, "---\nmeta:\n  title: Hello\n---\n\nBody.\n", false];
        yield 'yaml separator in toml' => [$gfm, "+++\ntitle: Hello\n[x]\n+++\n\nBody.\n", false];
        yield 'comment before the heading' => [$gfm, "<!-- note -->\n# Title\n", true];
        yield 'two comments before the heading' => [$gfm, "<!-- a -->\n\n<!--\nb\n-->\n\n# Title\n", true];
        yield 'front matter then comment then heading' => [$gfm, "---\nlayout: page\n---\n\n<!-- note -->\n# Title\n", true];
        yield 'html that is not a comment' => [$gfm, "<div>x</div>\n\n# Title\n", false];
        yield 'comment then html' => [$gfm, "<!-- a --><p>x</p>\n\n# Title\n", false];
        yield 'comment then paragraph' => [$gfm, "<!-- a -->\n\nBody.\n", false];
        yield 'heading after front matter' => [$gfm, "---\nlayout: page\n---\n\n# Title\n", true];
        yield 'commonmark has no front matter' => [Markdown::commonmark(...), "---\ntitle: Hello\n---\n\nBody.\n", false];
    }

    public function testTheTitleKeyIsConfigurable(): void
    {
        $source = "---\nname: Hello\n---\n\nBody.\n";
        $document = Markdown::gfm()->fromString($source);
        $options = new RuleRegistry()->createOptions('require-title', ['front-matter-title' => 'name']);

        self::assertFalse($document->lint(LintConfig::none()->withRule('require-title'))->isClean());
        self::assertTrue($document->lint(LintConfig::none()->withRule('require-title', options: $options))->isClean());
    }

    public function testNullKeyRequiresAHeading(): void
    {
        $document = Markdown::gfm()->fromString("---\ntitle: Hello\n---\n\nBody.\n");
        $config = LintConfig::none()->withRule('require-title', options: new RequireTitleOptions(null));
        $report = $document->lint($config);

        self::assertCount(1, $report);
        self::assertSame('Document must start with a top-level heading.', $report->problems[0]->message);
    }

    public function testInvalidKeyIsRejected(): void
    {
        $this->expectException(InvalidMarkdownArgumentException::class);
        $this->expectExceptionMessage('Front matter title key "a b" must contain only letters, digits, "_", "." and "-".');

        new RequireTitleOptions('a b');
    }

    /**
     * @param \Closure(string, string): mixed $decode
     */
    #[DataProvider('provideDecoders')]
    public function testADecoderReadsTheFrontMatter(\Closure $decode, bool $clean): void
    {
        $document = Markdown::gfm()->fromString("---\ntitle: Hello\n---\n\nBody.\n");
        $options = new RequireTitleOptions(frontMatterDecoder: new CallbackFrontMatterDecoder($decode));

        self::assertSame($clean, $document->lint(LintConfig::none()->withRule('require-title', options: $options))->isClean());
    }

    /**
     * @return iterable<string, array{\Closure(string, string): mixed, bool}>
     */
    public static function provideDecoders(): iterable
    {
        yield 'decoded title' => [static fn(): array => ['title' => 'Hello'], true];
        yield 'decoded non-string title' => [static fn(): array => ['title' => 2026], true];
        yield 'decoded empty title' => [static fn(): array => ['title' => '  '], false];
        yield 'decoded false title' => [static fn(): array => ['title' => false], false];
        yield 'decoded without title' => [static fn(): array => ['layout' => 'page'], false];
        yield 'decoded scalar' => [static fn(): string => 'Hello', false];
        yield 'decoder failure falls back to the line scan' => [static fn(): never => throw new \DomainException('bad'), true];
        yield 'decoder returning null falls back to the line scan' => [static fn(): mixed => null, true];
    }

    public function testRegistryPublishesTheOptions(): void
    {
        $metadata = new RuleRegistry()->metadataFor('require-title');

        self::assertNotNull($metadata);
        self::assertSame(RequireTitleOptions::class, $metadata->optionsClass);
        self::assertSame(['front-matter-title', 'front-matter-decoder'], array_map(
            static fn($option): string => $option->name,
            $metadata->options,
        ));
        self::assertSame('title', $metadata->options[0]->default);
    }
}
