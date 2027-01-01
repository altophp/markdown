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

use Alto\Markdown\Lint\Link\AnchorCheck;
use Alto\Markdown\Lint\Link\DeferringLinkTargetResolver;
use Alto\Markdown\Lint\Link\DocumentAnchors;
use Alto\Markdown\Lint\Link\FilesystemLinkTargetResolver;
use Alto\Markdown\Lint\Link\LinkContext;
use Alto\Markdown\Lint\Link\LinkTargetKind;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Linter;
use Alto\Markdown\Lint\Options\NoDeadCrossFileAnchorsOptions;
use Alto\Markdown\Lint\RuleRegistry;
use Alto\Markdown\Markdown;
use Alto\Markdown\Parser\Instrumentation;
use PHPUnit\Framework\TestCase;

final class NoDeadCrossFileAnchorsRuleTest extends TestCase
{
    use LinkFixture;

    private const array FILES = [
        'README.md' => "# Project\n\n## Install\n\n<a id=\"Custom\"></a>\n",
        'docs/guide.md' => "# Guide\n\n## Usage\n\n## Usage\n\nText <span id=\"inline\">x</span>.\n",
        'docs/notes.txt' => "notes\n",
        'docs/sub/' => '',
    ];

    public function testExistingAnchorsPass(): void
    {
        $source = <<<'MD'
            [a](../README.md#install) [b](../README.md#INSTALL) [c](../README.md#custom) [d](guide.md#usage-1)
            [e](guide#inline) [f](./guide.md#top) [g](guide.md) [h](guide.md#) [i](notes.txt#x)
            [j](missing.md#x) [k](sub/#x) [l](guide.md?plain=1#L3) [m](/docs/guide.md#nope) [n](#local)
            [o](https://example.com/x.md#nope) [p](../../outside.md#x) [q](guide.md#${id}) [r](guide.md#{{slug}})
            [s](guide.md/#nope)
            MD;

        self::assertSame([], $this->problems($source));
    }

    public function testMissingAnchorsAreReported(): void
    {
        $source = "[a](../README.md#instal) [b](guide.md#usage-2) [c](guide#Usage%20x) [ref]\n\n[ref]: guide.md#gone\n";

        self::assertSame(
            [
                ['[a](../README.md#instal)', 'Link target "../README.md#instal" does not match any heading or HTML anchor in that file.'],
                ['[b](guide.md#usage-2)', 'Link target "guide.md#usage-2" does not match any heading or HTML anchor in that file.'],
                ['[c](guide#Usage%20x)', 'Link target "guide#Usage x" does not match any heading or HTML anchor in that file.'],
                ['[ref]', 'Link target "guide.md#gone" does not match any heading or HTML anchor in that file.'],
            ],
            $this->problems($source),
        );
    }

    public function testOptionsFollowNoDeadAnchor(): void
    {
        $options = new NoDeadCrossFileAnchorsOptions(allow: ['#generated'], htmlAnchors: false, ignoreCase: false, root: '.');
        $source = "[a](../README.md#Install) [b](../README.md#custom) [c](guide.md#generated) [d](guide.md#top) [e](/docs/guide.md#nope)\n";

        self::assertSame(
            [
                ['[a](../README.md#Install)', 'Link target "../README.md#Install" does not match any heading in that file.'],
                ['[b](../README.md#custom)', 'Link target "../README.md#custom" does not match any heading in that file.'],
                ['[d](guide.md#top)', 'Link target "guide.md#top" does not match any heading in that file.'],
                ['[e](/docs/guide.md#nope)', 'Link target "/docs/guide.md#nope" does not match any heading in that file.'],
            ],
            $this->problems($source, $options),
        );
    }

    public function testAddedDocumentsAreNotParsedAgain(): void
    {
        $root = $this->project(self::FILES);
        $resolver = new FilesystemLinkTargetResolver($root);
        $markdown = Markdown::gfm();
        $readme = $markdown->fromString("# Project\n\n[a](docs/guide.md#usage) [b](docs/guide.md#nope)\n");
        $guide = $markdown->fromString("# Guide\n\n## Usage\n\n[c](../README.md#project) [d](guide.md#guide)\n");
        $resolver->addDocument($root . '/README.md', $readme);
        $resolver->addDocument($root . '/docs/guide.md', $guide);
        $linter = new Linter(LintConfig::none()->withRule('no-dead-cross-file-anchors'));

        Instrumentation::reset();
        $problems = [
            ...$linter->lint($readme, $resolver->context($root . '/README.md')),
            ...$linter->lint($guide, $resolver->context($root . '/docs/guide.md')),
        ];

        self::assertSame(0, Instrumentation::$syntaxParses);
        self::assertCount(1, $problems);
        self::assertSame('Link target "docs/guide.md#nope" does not match any heading or HTML anchor in that file.', $problems[0]->message);
    }

    public function testADeferringResolverAnswersTheChecksLater(): void
    {
        $root = $this->project(self::FILES);
        $resolver = new class ($root) implements DeferringLinkTargetResolver {
            /**
             * @var list<AnchorCheck>
             */
            public array $checks = [];

            private FilesystemLinkTargetResolver $files;

            public function __construct(string $root)
            {
                $this->files = new FilesystemLinkTargetResolver($root);
            }

            public function root(): string
            {
                return $this->files->root();
            }

            public function kind(string $path, bool $caseSensitive = true): LinkTargetKind
            {
                return $this->files->kind($path, $caseSensitive);
            }

            public function anchors(string $path): ?DocumentAnchors
            {
                throw new \LogicException('A deferred check does not read the anchors.');
            }

            public function defer(AnchorCheck $check): bool
            {
                if (str_ends_with($check->target, 'README.md')) {
                    $this->checks[] = $check;

                    return true;
                }

                return false;
            }
        };
        $source = "[a](../README.md#instal) [b](../README.md#install)\n";
        $report = new Linter(LintConfig::none()->withRule('no-dead-cross-file-anchors', options: new NoDeadCrossFileAnchorsOptions(htmlAnchors: false)))
            ->lint(Markdown::gfm()->fromString($source), new LinkContext($root . '/docs/index.md', $resolver));

        self::assertCount(0, $report);
        self::assertCount(2, $resolver->checks);
        [$missing, $found] = $resolver->checks;
        self::assertSame($root . '/docs/index.md', $missing->documentPath);
        new Linter(LintConfig::recommended())->lint(
            Markdown::gfm()->fromString("[c](../README.md#instal)\n"),
            new LinkContext($root . '/docs/other.md', $resolver),
        );
        self::assertCount(3, $resolver->checks);
        self::assertSame($root . '/docs/other.md', $resolver->checks[2]->documentPath);
        self::assertSame($missing->target, $resolver->checks[2]->target);
        self::assertSame($root . '/README.md', $missing->target);
        self::assertSame('instal', $missing->fragment);
        self::assertFalse($missing->htmlAnchors);
        self::assertTrue($missing->ignoreCase);

        $anchors = new DocumentAnchors(['project', 'install'], ['Custom']);
        self::assertSame($missing->problem, $missing->problemFor($anchors));
        self::assertSame('Link target "../README.md#instal" does not match any heading in that file.', $missing->problem->message);
        self::assertNull($found->problemFor($anchors));
        self::assertNull($missing->problemFor(null));
    }

    public function testHtmlLinksAreChecked(): void
    {
        $source = "<a href=\"guide.md#usage\">ok</a> <a href=\"guide.md#nope\">bad</a>\n\n<div>\n<a href='../README.md#instal'>bad</a>\n</div>\n";

        self::assertSame(
            [
                ['<a href="guide.md#nope">', 'Link target "guide.md#nope" does not match any heading or HTML anchor in that file.'],
                ["<a href='../README.md#instal'>", 'Link target "../README.md#instal" does not match any heading or HTML anchor in that file.'],
            ],
            $this->problems($source),
        );
        self::assertSame([], $this->problems($source, new NoDeadCrossFileAnchorsOptions(html: false)));
    }

    public function testMetadata(): void
    {
        $metadata = new RuleRegistry()->metadataFor('no-dead-cross-file-anchors');

        self::assertNotNull($metadata);
        self::assertTrue($metadata->crossFile);
        self::assertSame(['allow', 'html-anchors', 'ignore-case', 'root', 'html'], array_map(static fn($option): string => $option->name, $metadata->options));
    }

    /**
     * @return list<array{string, string}>
     */
    private function problems(string $source, ?NoDeadCrossFileAnchorsOptions $options = null): array
    {
        $root = $this->project(self::FILES);
        $context = new FilesystemLinkTargetResolver($root)->context($root . '/docs/index.md');
        $report = new Linter(LintConfig::none()->withRule('no-dead-cross-file-anchors', options: $options))
            ->lint(Markdown::gfm()->fromString($source), $context);
        $problems = [];

        foreach ($report as $problem) {
            $problems[] = [
                substr($source, $problem->range->startOffset, $problem->range->endOffset - $problem->range->startOffset),
                $problem->message,
            ];
        }

        return $problems;
    }
}
