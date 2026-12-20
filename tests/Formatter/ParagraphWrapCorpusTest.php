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

namespace Alto\Markdown\Tests\Formatter;

use Alto\Markdown\Markdown;
use Alto\Markdown\MarkdownFactory;
use Alto\Markdown\Operation\DisjointPatchLowerer;
use Alto\Markdown\Profile\GfmProfile;
use Alto\Markdown\Profile\ProfileCompiler;
use Alto\Markdown\Render\MarkdownStyle;
use Alto\Markdown\Tests\Conformance\SpecExample;
use Alto\Markdown\Tests\Conformance\TestHtmlRenderer;
use Alto\Markdown\Tests\Support\MarkdownCorpus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Rewrapping must never change what a document means: every CommonMark and
 * GFM example renders the same after it, at every width, and a second pass
 * changes nothing.
 */
final class ParagraphWrapCorpusTest extends TestCase
{
    /**
     * @return iterable<string, array{int}>
     */
    public static function widths(): iterable
    {
        foreach ([20, 40] as $width) {
            yield 'width ' . $width => [$width];
        }
    }

    #[Test]
    #[DataProvider('widths')]
    public function theSpecExamplesRenderTheSame(int $width): void
    {
        $commonMarkRenderer = new TestHtmlRenderer();
        $gfmRenderer = new TestHtmlRenderer(new ProfileCompiler()->compile(new GfmProfile()));
        $failures = [];

        foreach (MarkdownCorpus::commonMarkExamples() as $example) {
            $failure = $this->failure(Markdown::commonmark(), $commonMarkRenderer, $example, $width);

            if (null !== $failure) {
                $failures[] = 'commonmark ' . $failure;
            }
        }

        foreach (MarkdownCorpus::gfmExamples() as $example) {
            $renderer = 'Autolinks' === $example->section ? $commonMarkRenderer : $gfmRenderer;
            $failure = $this->failure(Markdown::gfm(), $renderer, $example, $width);

            if (null !== $failure) {
                $failures[] = 'gfm ' . $failure;
            }
        }

        self::assertSame([], $failures, implode("\n", $failures));
    }

    #[Test]
    #[DataProvider('widths')]
    public function realAndGeneratedDocumentsRenderTheSame(int $width): void
    {
        $failures = [];

        foreach (MarkdownCorpus::realAndGeneratedDocuments() as $name => $source) {
            try {
                $first = $this->wrapped(Markdown::github(), $source, $width);

                if ($this->normalized(Markdown::github()->fromString($source)->toHtml()) !== $this->normalized(Markdown::github()->fromString($first)->toHtml())) {
                    $failures[] = $name . ': the rendering changed.';
                }

                if ($first !== $this->wrapped(Markdown::github(), $first, $width)) {
                    $failures[] = $name . ': a second pass changed the bytes.';
                }
            } catch (\Throwable $error) {
                $failures[] = $name . ': ' . $error::class . ': ' . $error->getMessage();
            }
        }

        self::assertSame([], $failures, implode("\n", $failures));
    }

    private function failure(MarkdownFactory $factory, TestHtmlRenderer $renderer, SpecExample $example, int $width): ?string
    {
        try {
            $first = $this->wrapped($factory, $example->markdown, $width);

            if ($this->normalized($example->html) !== $this->normalized($renderer->render($first))) {
                return \sprintf('example %d (%s) changed the rendering.', $example->example, $example->section);
            }

            if ($first !== $this->wrapped($factory, $first, $width)) {
                return \sprintf('example %d (%s): a second pass changed the bytes.', $example->example, $example->section);
            }
        } catch (\Throwable $error) {
            return \sprintf('example %d (%s): %s: %s', $example->example, $example->section, $error::class, $error->getMessage());
        }

        return null;
    }

    private function wrapped(MarkdownFactory $factory, string $source, int $width): string
    {
        $document = $factory->fromString($source);
        $document->format(new MarkdownStyle(wrapWidth: $width));

        return new DisjointPatchLowerer()->lower($document->model(), $document->model()->journal())->bytes;
    }

    /**
     * A soft line break and a space render the same: only the amount of
     * whitespace between tags is ignored, never the text itself.
     */
    private function normalized(string $html): string
    {
        return (string) preg_replace('/\s+/', ' ', $html);
    }
}
