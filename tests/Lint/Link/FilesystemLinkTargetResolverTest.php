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
use Alto\Markdown\Lint\Link\DocumentAnchors;
use Alto\Markdown\Lint\Link\FilesystemLinkTargetResolver;
use Alto\Markdown\Lint\Link\LinkContext;
use Alto\Markdown\Lint\Link\LinkTargetKind;
use Alto\Markdown\Lint\Link\LinkTargetResolver;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Linter;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Markdown;
use Alto\Markdown\MarkdownFactory;
use Alto\Markdown\Traversal\TapeDocumentTraversal;
use PHPUnit\Framework\TestCase;

final class FilesystemLinkTargetResolverTest extends TestCase
{
    use LinkFixture;

    public function testKindsAreRememberedPerCaseMode(): void
    {
        $root = $this->project(['docs/Guide.md' => "# Guide\n", 'assets/' => '']);
        $resolver = new FilesystemLinkTargetResolver($root . '/');

        self::assertSame($root, $resolver->root());
        self::assertSame(LinkTargetKind::File, $resolver->kind($root . '/docs/Guide.md'));
        self::assertSame(LinkTargetKind::File, $resolver->kind($root . '/docs/./x/../Guide.md'));
        self::assertSame(LinkTargetKind::Directory, $resolver->kind($root . '/assets'));
        self::assertSame(LinkTargetKind::Missing, $resolver->kind($root . '/docs/missing.md'));
        self::assertSame(LinkTargetKind::Missing, $resolver->kind($root . '/docs/guide.md'));
        self::assertSame(LinkTargetKind::Missing, $resolver->kind($root . '/Docs/Guide.md'));

        unlink($root . '/docs/Guide.md');
        self::assertSame(LinkTargetKind::File, $resolver->kind($root . '/docs/Guide.md'), 'remembered');
    }

    public function testCaseInsensitiveLookupFollowsTheFileSystem(): void
    {
        $root = $this->project(['Guide.md' => "# Guide\n"]);
        $resolver = new FilesystemLinkTargetResolver($root);
        $insensitive = !file_exists($root . '/guide.md') ? LinkTargetKind::Missing : LinkTargetKind::File;

        self::assertSame($insensitive, $resolver->kind($root . '/guide.md', false));
    }

    public function testAnchorsAreReadOnceAndAddedDocumentsWin(): void
    {
        $root = $this->project(['a.md' => "# Alpha\n\n<a id=\"Custom\"></a>\n", 'broken.md' => '']);
        $resolver = new FilesystemLinkTargetResolver($root);

        $anchors = $resolver->anchors($root . '/a.md');
        self::assertInstanceOf(DocumentAnchors::class, $anchors);
        self::assertTrue($anchors->has('alpha'));
        self::assertSame($anchors, $resolver->anchors($root . '/a.md'));
        self::assertNull($resolver->anchors($root . '/missing.md'));
        self::assertNull($resolver->anchors($root));

        $resolver->addDocument($root . '/a.md', Markdown::gfm()->fromString("# Beta\n"));
        $added = $resolver->anchors($root . '/a.md');
        self::assertNotNull($added);
        self::assertFalse($added->has('alpha'));
        self::assertTrue($added->has('beta'));

        $resolver->addDocument($root . '/stdin.md', Markdown::gfm()->fromString("# Piped\n"));
        self::assertSame(LinkTargetKind::File, $resolver->kind($root . '/stdin.md'));
        $piped = $resolver->anchors($root . '/stdin.md');
        self::assertNotNull($piped);
        self::assertTrue($piped->has('piped'));
    }

    public function testAFileTheParserRejectsHasNoAnchors(): void
    {
        $root = $this->project(['a.md' => "# Alpha\n"]);
        $markdown = self::createStub(MarkdownFactory::class);
        $markdown->method('fromString')->willThrowException(new InvalidMarkdownArgumentException('Rejected.'));

        self::assertNull((new FilesystemLinkTargetResolver($root, $markdown))->anchors($root . '/a.md'));
    }

    public function testDocumentAnchorsMatchHeadingsAndHtmlAnchors(): void
    {
        $anchors = DocumentAnchors::fromDocument(Markdown::gfm()->fromString(
            "# Guide\n\n## Usage\n\n## Usage\n\n<div id=\"Block\"></div>\n\nText <a name=\"Inline\"></a>.\n\n## 2024\n",
        ));

        self::assertTrue($anchors->has('guide'));
        self::assertTrue($anchors->has('usage-1'));
        self::assertTrue($anchors->has('2024'));
        self::assertTrue($anchors->has('USAGE'));
        self::assertFalse($anchors->has('USAGE', ignoreCase: false));
        self::assertTrue($anchors->has('block'));
        self::assertTrue($anchors->has('Block', ignoreCase: false));
        self::assertFalse($anchors->has('block', ignoreCase: false));
        self::assertTrue($anchors->has('inline'));
        self::assertFalse($anchors->has('inline', htmlAnchors: false));
        self::assertFalse($anchors->has('missing'));
        self::assertTrue(DocumentAnchors::fromDocument(Markdown::gfm()->fromString("# Plain\n"))->has('plain'));
        self::assertSame(['guide', 'usage', 'usage-1', '2024'], $anchors->headings());
        self::assertSame(['Block', 'Inline'], $anchors->html());

        $attributes = DocumentAnchors::fromDocument(Markdown::gfm()->fromString(
            "# Identity and names\n\n<div\nID=\"Upper\"></div>\n\nText <a\tname = \"spaced\"></a>.\n",
        ));
        self::assertSame(['Upper', 'spaced'], $attributes->html());

        $copy = new DocumentAnchors($anchors->headings(), $anchors->html());
        self::assertTrue($copy->has('2024'));
        self::assertTrue($copy->has('block'));
    }

    public function testContextNeedsAnAbsolutePath(): void
    {
        $resolver = new FilesystemLinkTargetResolver('/project');

        self::assertSame('/project/docs/a.md', $resolver->context('/project/docs/./b/../a.md')->documentPath);
        self::assertSame('C:/project/a.md', (new LinkContext('C:\\project\\a.md', $resolver))->documentPath);

        $this->expectException(InvalidMarkdownArgumentException::class);
        $resolver->context('docs/a.md');
    }

    public function testLinterPassesTheContextToTheRules(): void
    {
        $resolver = new class implements LinkTargetResolver {
            public function root(): string
            {
                return '/project';
            }

            public function kind(string $path, bool $caseSensitive = true): LinkTargetKind
            {
                return LinkTargetKind::Missing;
            }

            public function anchors(string $path): ?DocumentAnchors
            {
                return null;
            }
        };
        $context = new LinkContext('/project/README.md', $resolver);

        self::assertNull(new RuleContext(new TapeDocumentTraversal(), LintConfig::none())->links);
        self::assertTrue((new Linter(LintConfig::none()))->lint(Markdown::gfm()->fromString("# T\n"), $context)->isClean());
    }
}
