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

use Alto\Markdown\Document\ParsedDocumentModel;
use Alto\Markdown\Markdown;
use Alto\Markdown\Node\Block;
use Alto\Markdown\Operation\BlockWrapper;
use Alto\Markdown\Operation\DisjointPatchLowerer;
use Alto\Markdown\Render\MarkdownRenderer;
use Alto\Markdown\Render\RenderContext;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(DisjointPatchLowerer::class)]
#[CoversClass(MarkdownRenderer::class)]
#[CoversClass(RenderContext::class)]
#[CoversClass(ParsedDocumentModel::class)]
final class CombinedBlockEditsTest extends TestCase
{
    private const string SOURCE = "# Guide\n\nUsage instructions.\n\nRun _Composer_, then  wait.\n\nThird step.\n";

    public function testMovePlusCloneKeepsUntouchedBlocks(): void
    {
        $document = Markdown::github()->fromString(self::SOURCE);
        [$usage, $run, $third] = $this->paragraphs($document->query()->kind('paragraph')->get()->all());

        $run->moveAfter($third);
        $third->cloneAfter($third);

        self::assertSame(
            "# Guide\n\nUsage instructions.\n\nThird step.\n\nThird step.\n\nRun _Composer_, then  wait.\n",
            $document->toMarkdown(),
        );
    }

    public function testClonePlusWrapKeepsUntouchedBlocks(): void
    {
        $document = Markdown::github()->fromString(self::SOURCE);
        [$usage, $run] = $this->paragraphs($document->query()->kind('paragraph')->get()->all());

        $run->cloneAfter($run)->wrap(BlockWrapper::quote());

        self::assertSame(
            "# Guide\n\nUsage instructions.\n\nRun _Composer_, then  wait.\n\n> Run _Composer_, then  wait.\n\nThird step.\n",
            $document->toMarkdown(),
        );
    }

    public function testWrapPlusCloneOnAdjacentBlocksKeepsUntouchedBlocks(): void
    {
        $document = Markdown::github()->fromString(self::SOURCE);
        [$usage, $run] = $this->paragraphs($document->query()->kind('paragraph')->get()->all());

        $run->wrap(BlockWrapper::quote());
        $usage->cloneAfter($usage);
        $usage->cloneAfter($usage);

        self::assertSame(
            "# Guide\n\nUsage instructions.\n\nUsage instructions.\n\nUsage instructions.\n\n> Run _Composer_, then  wait.\n\nThird step.\n",
            $document->toMarkdown(),
        );
    }

    /**
     * @param list<mixed> $nodes
     *
     * @return list<Block>
     */
    private function paragraphs(array $nodes): array
    {
        $blocks = [];

        foreach ($nodes as $node) {
            self::assertInstanceOf(Block::class, $node);
            $blocks[] = $node;
        }

        return $blocks;
    }
}
