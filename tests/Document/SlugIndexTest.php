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

use Alto\Markdown\Document\GitHubSlugger;
use Alto\Markdown\Document\GitHubSlugSequence;
use Alto\Markdown\Extension\HeadingPermalink\HeadingPermalinkExtension;
use Alto\Markdown\Extension\HeadingPermalink\HeadingPermalinkPolicy;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Markdown;
use Alto\Markdown\Node\Heading;
use Alto\Markdown\Parser\Instrumentation;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SlugIndexTest extends TestCase
{
    protected function tearDown(): void
    {
        Instrumentation::reset();
    }

    #[DataProvider('provideSlugFixtures')]
    public function testGitHubSluggerFixtures(string $text, string $slug): void
    {
        self::assertSame($slug, GitHubSlugger::slug($text));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function provideSlugFixtures(): iterable
    {
        yield 'punctuation' => ['Hello, world!', 'hello-world'];
        yield 'unicode' => ['Café déjà vu', 'café-déjà-vu'];
        // GitHub removes "&" and keeps both spaces around it.
        yield 'markup text input' => ['Install Code & More', 'install-code--more'];
        yield 'hyphen kept' => ['API-v2 Reference', 'api-v2-reference'];
        yield 'underscores kept' => ['Overriding __clone()', 'overriding-__clone'];
        yield 'inner underscore' => ['a_b', 'a_b'];
        yield 'snake case identifier' => ['MAX_INPUT_SIZE option', 'max_input_size-option'];
        yield 'every space is a hyphen' => ['a  b', 'a--b'];
        yield 'hyphens are not collapsed' => ['a - b', 'a---b'];
        yield 'emoji removed between spaces' => ["Été \u{1F600} test", 'été--test'];
        yield 'trailing emoji leaves a hyphen' => ["Done \u{2705}", 'done-'];
        yield 'dots and slashes removed' => ['v1.2.3 / next', 'v123--next'];
        yield 'lowercase keeps sharp s' => ['Straße', 'straße'];
        yield 'capital sharp s lowercases to sharp s' => ["\u{1E9E}", "\u{00DF}"];
        yield 'micro sign is not folded' => ["5 \u{00B5}s", "5-\u{00B5}s"];
        yield 'greek capitals' => ['ΑΒΓ', 'αβγ'];
        yield 'final sigma' => ['ΟΔΟΣ', 'οδος'];
        yield 'Cherokee' => ['ᎠᎡ', 'ꭰꭱ'];
        yield 'greek capital with prosgegrammeni' => ["\u{1F88}", "\u{1F80}"];
        yield 'combining marks kept' => ["Cafe\u{0301}", "cafe\u{0301}"];
        yield 'cjk' => ['日本語 テスト', '日本語-テスト'];
        yield 'superscript digits removed' => ['x² note', 'x-note'];
        yield 'non-breaking space removed' => ["a\u{00A0}b", 'ab'];
        yield 'only punctuation' => ['!!!', ''];
    }

    public function testAnchorsUseHeadingTextWithoutTagsOrImageDescriptions(): void
    {
        $source = <<<'MD'
            # Using **<kbd>Ctrl</kbd>**+C

            # Using Ctrl+C![icon](icon.png)

            # `<kbd>`

            [First](#using-ctrlc) [Second](#using-ctrlc-1) [Code](#kbd)
            MD;
        $factory = Markdown::github()->with(new HeadingPermalinkExtension());
        $document = $factory->fromString($source);
        self::assertTrue($document->lint(LintConfig::none()->withRule('no-dead-anchor'))->isClean());

        $html = $factory->toHtml($source);
        self::assertSame($html, $document->toHtml());
        self::assertStringContainsString('id="content-using-ctrlc"', $html);
        self::assertStringContainsString('id="content-using-ctrlc-1"', $html);
        self::assertStringContainsString('id="content-kbd"', $html);
    }

    public function testDuplicateSlugsFollowGitHubSuffixes(): void
    {
        $sequence = new GitHubSlugSequence();

        self::assertSame(
            ['foo', 'foo-1', 'foo-1-1', 'foo-2', '', '-1'],
            [
                $sequence->next('Foo'),
                $sequence->next('Foo'),
                $sequence->next('Foo 1'),
                $sequence->next('foo'),
                $sequence->next('!'),
                $sequence->next('?'),
            ],
        );
    }

    public function testDeadAnchorAcceptsGitHubAnchorsFromARealReadme(): void
    {
        // Excerpt of myclabs/deep-copy README.md: its table of contents
        // links to "#overriding-__clone", which GitHub resolves.
        $document = Markdown::github()->fromString(<<<'MD'
            # DeepCopy

            1. [How](#how)
            1. [Why](#why)
                1. [Using simply `clone`](#using-simply-clone)
                1. [Overriding `__clone()`](#overriding-__clone)
                1. [With `DeepCopy`](#with-deepcopy)
            1. [Going further](#going-further)
                1. [Matchers](#matchers)
                    1. [Property name](#property-name)
                    1. [Specific property](#specific-property)
                    1. [Type](#type)

            ## How

            ## Why

            ### Using simply `clone`

            ### Overriding `__clone()`

            ### With `DeepCopy`

            ## Going further

            ### Matchers

            #### Property name

            #### Specific property

            #### Type
            MD);

        self::assertTrue($document->lint((new LintConfig())->withRule('no-dead-anchor'))->isClean());
    }

    public function testDeadAnchorReportsTheCollapsedFormGitHubDoesNotProduce(): void
    {
        $document = Markdown::github()->fromString("# A\n\n## Install Code & More\n\n[ok](#install-code--more) [ko](#install-code-more)\n");

        $report = $document->lint((new LintConfig())->withRule('no-dead-anchor'));

        self::assertCount(1, $report);
        self::assertStringContainsString('#install-code-more', $report->problems[0]->message);
    }

    public function testRenderedHeadingIdsUseTheSameSlugs(): void
    {
        $html = Markdown::github()
            ->with(new HeadingPermalinkExtension(new HeadingPermalinkPolicy()))
            ->toHtml("## Overriding `__clone()`\n\n## a  b\n");

        self::assertStringContainsString('id="content-overriding-__clone"', $html);
        self::assertStringContainsString('id="content-a--b"', $html);
    }

    public function testAnchorIndexIsBuiltOncePerDocumentGeneration(): void
    {
        $markdown = "# Doc\n\n";

        for ($i = 0; $i < 500; ++$i) {
            $markdown .= "## Section {$i}\n\nSee [link](#section-{$i}) and [missing](#nope-{$i}).\n\n";
        }

        $document = Markdown::github()->fromString($markdown);
        Instrumentation::reset();

        $report = $document->lint((new LintConfig())->withRule('no-dead-anchor'));

        $builds = Instrumentation::$headingSlugIndexBuilds;

        self::assertCount(500, $report);
        self::assertSame(1, $builds);

        $document->lint((new LintConfig())->withRule('no-dead-anchor'));
        self::assertSame(1, Instrumentation::$headingSlugIndexBuilds);
    }

    public function testAnchorIndexFollowsEdits(): void
    {
        $document = Markdown::github()->fromString("# Doc\n\n## Old\n\n[a](#new)\n");
        $config = (new LintConfig())->withRule('no-dead-anchor');

        self::assertCount(1, $document->lint($config));

        $heading = $document->headings(2)->first();
        self::assertNotNull($heading);
        $heading->rename('New');

        self::assertCount(0, $document->lint($config));
    }

    public function testDeadAnchorLintAcceptsDuplicateHeadingSlug(): void
    {
        $document = Markdown::github()->fromString(<<<'MD'
            # Intro

            ## Intro

            See [duplicate](#intro-1).
            MD);

        self::assertTrue($document->lint((new LintConfig())->withRule('no-dead-anchor'))->isClean());
    }

    public function testDeadAnchorLintReportsMissingAnchorWithoutFix(): void
    {
        $document = Markdown::github()->fromString(<<<'MD'
            # Intro

            See [missing](#missing-anchor).
            MD);

        $report = $document->lint((new LintConfig())->withRule('no-dead-anchor'));

        self::assertFalse($report->isClean());
        self::assertCount(1, $report->problems);
        self::assertContainsOnlyInstancesOf(LintProblem::class, $report->problems);
        self::assertSame('no-dead-anchor', $report->problems[0]->ruleId);
        self::assertNull($report->problems[0]->fix);
        self::assertStringContainsString('#missing-anchor', $report->problems[0]->message);
    }

    public function testSlugIndexWorksAcrossV1Profiles(): void
    {
        foreach ([Markdown::commonmark(), Markdown::gfm(), Markdown::github()] as $factory) {
            $document = $factory->fromString("# Café\n\n[ok](#café)\n");

            self::assertTrue($document->lint((new LintConfig())->withRule('no-dead-anchor'))->isClean());
        }
    }

    public function testHeadingAnchorAccessorIsNotPublicInV1(): void
    {
        self::assertFalse(method_exists(Heading::class, 'anchor'));
    }
}
