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

use Alto\Markdown\Document\InMemoryEditJournal;
use Alto\Markdown\Document\ParsedDocumentModel;
use Alto\Markdown\DocumentModel;
use Alto\Markdown\Exception\FileConflictException;
use Alto\Markdown\Exception\PatchConflictException;
use Alto\Markdown\Exception\SourceSizeLimitException;
use Alto\Markdown\Fixer\FixPlan;
use Alto\Markdown\Formatter\DocumentFormatRunner;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Linter;
use Alto\Markdown\Lint\LintFixer;
use Alto\Markdown\Lint\Options\RequireCodeBlockLanguageOptions;
use Alto\Markdown\Markdown;
use Alto\Markdown\MarkdownDocument;
use Alto\Markdown\Node\CodeBlock;
use Alto\Markdown\Operation\Diff;
use Alto\Markdown\Operation\SaveOptions;
use Alto\Markdown\Parser\Instrumentation;
use Alto\Markdown\Parser\ParseOptions;
use Alto\Markdown\Render\MarkdownStyle;
use Alto\Markdown\Render\RenderOptions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class DocumentConsistencyTest extends TestCase
{
    public function testFixUpdatesQueriesAndBothRenderersInPlace(): void
    {
        $config = LintConfig::none()->withRule('heading-punctuation');
        $doc = Markdown::github()->fromString("# Hello.\n");
        $title = $doc->title();
        self::assertNotNull($title);

        self::assertSame($doc, $doc->fix($config));
        self::assertFalse($title->exists());
        self::assertSame('Hello', $doc->title()?->text());
        self::assertSame(['# Hello'], $doc->stats()->outline);
        self::assertSame("# Hello\n", $doc->toMarkdown());
        self::assertSame("# Hello\n", $doc->toMarkdown(new RenderOptions()));
        self::assertSame("<h1>Hello</h1>\n", $doc->toHtml());
        self::assertTrue($doc->lint($config)->isClean());
        self::assertTrue((new Linter($config))->lint($doc)->isClean());

        $current = $doc->title();
        $doc->fix($config)->format();
        self::assertTrue($current->exists());
        self::assertTrue($doc->hasChanges());
    }

    public function testFormatUpdatesHtmlAndSourcePositions(): void
    {
        $doc = Markdown::github()->fromString("  hello\nworld   \n");
        $config = LintConfig::none()->withRule('paragraph-layout')->withRule('no-trailing-spaces');
        self::assertFalse($doc->lint($config)->isClean());

        $doc->format();

        self::assertSame("hello world\n", $doc->toMarkdown());
        self::assertSame("<p>hello world</p>\n", $doc->toHtml());
        self::assertTrue($doc->lint($config)->isClean());
        self::assertSame($doc->toMarkdown(), $doc->lint($config)->source?->bytes);
    }

    public function testRenamedHeadingCannotDeletePunctuationInAnotherBlock(): void
    {
        $doc = Markdown::github()->fromString("Alpha.\n\n# Title\n");
        $current = $doc->title()?->rename('Monday');
        $config = LintConfig::none()->withRule('heading-punctuation');

        self::assertTrue($doc->lint($config)->isClean());
        $doc->fix($config);
        self::assertSame("Alpha.\n\n# Monday\n", $doc->toMarkdown());
        self::assertTrue($current?->exists());
    }

    #[DataProvider('headingEdits')]
    public function testFixTargetsTheEditedHeadingOnly(string $edit): void
    {
        $factory = Markdown::github();
        $doc = $factory->fromString("\xEF\xBB\xBF# Héllo\r\n");
        $title = $doc->title();
        self::assertNotNull($title);

        match ($edit) {
            'rename' => $title->rename('Next.'),
            'replace' => $title->replaceWith("## Next.\n"),
            'insert' => $title->insertAfter("## Next.\n"),
            'ensure' => $doc->ensure()->section('Next.', 2)->apply(),
            default => self::fail('Unknown heading edit.'),
        };

        $bytes = $doc->toMarkdown();
        $config = LintConfig::none()->withRule('heading-punctuation');
        $report = (new Linter($config))->lint($doc);
        self::assertCount(1, $report);
        self::assertSame(strpos($bytes, '.'), $report->problems[0]->range->startOffset);
        self::assertSame($factory->fromString($bytes)->lint($config)->toArray(), $report->toArray());

        $doc->fix($config);
        self::assertSame(str_replace('Next.', 'Next', $bytes), $doc->toMarkdown());
        self::assertTrue($doc->lint($config)->isClean());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function headingEdits(): iterable
    {
        foreach (['rename', 'replace', 'insert', 'ensure'] as $edit) {
            yield $edit => [$edit];
        }
    }

    public function testFixAfterRenameCannotTurnUnrelatedProseIntoALink(): void
    {
        $paragraph = 'This is a fairly long paragraph containing text.';
        $config = LintConfig::none()->withRule('no-bare-urls');
        foreach (["# Title\n\n{$paragraph}\n", "{$paragraph}\n\n# Title\n"] as $source) {
            $doc = Markdown::github()->fromString($source);
            $doc->title()?->rename('New title https://example.com');
            $doc->fix($config);
            self::assertSame(str_replace('# Title', '# New title <https://example.com>', $source), $doc->toMarkdown());
            self::assertTrue($doc->lint($config)->isClean());
        }
    }

    public function testLintCachesOnlyTheCurrentRevisionAndDoesNotInvalidateHandles(): void
    {
        $doc = Markdown::github()->fromString("# Title\n");
        $current = $doc->title()?->rename('Title.');
        self::assertNotNull($current);
        $config = LintConfig::none()->withRule('heading-punctuation');
        Instrumentation::reset();
        $first = $doc->lint($config);
        self::assertSame($first->source, $doc->lint($config)->source);
        self::assertSame(1, Instrumentation::$syntaxParses);
        self::assertTrue($current->exists());
        $current->rename('Title');
        self::assertTrue($doc->lint($config)->isClean());
        self::assertCount(1, $first);
        self::assertSame("# Title.\n", $first->source?->bytes);
        self::assertFalse($doc->hasChanges());
    }

    public function testRetainedFixCannotBeAppliedToAnotherRevision(): void
    {
        $doc = Markdown::github()->fromString("# First.\n");
        $fix = $doc->lint(LintConfig::none()->withRule('heading-punctuation'))->problems[0]->fix;
        self::assertNotNull($fix);
        self::assertSame('remove trailing heading punctuation', $fix->describe());
        $doc->fix(LintConfig::none()->withRule('heading-punctuation'));
        try {
            new FixPlan([$fix])->applyTo($doc->model());
            self::fail('Expected stale fix to be rejected.');
        } catch (PatchConflictException) {
            self::assertSame("# First\n", $doc->toMarkdown());
        }
    }

    public function testAStaleFixRejectsTheWholePlanBeforeAnyEdit(): void
    {
        $doc = Markdown::github()->fromString("# First.\n\nMore");
        $heading = LintConfig::none()->withRule('heading-punctuation');
        $stale = $doc->lint($heading)->problems[0]->fix;
        self::assertNotNull($stale);
        $doc->fix($heading);
        $fresh = $doc->lint(LintConfig::none()->withRule('final-newline'))->problems[0]->fix;
        self::assertNotNull($fresh);

        try {
            new FixPlan([$fresh, $stale])->applyTo($doc->model());
            self::fail('Expected a conflict between revisions.');
        } catch (PatchConflictException) {
            self::assertSame("# First\n\nMore", $doc->toMarkdown());
            self::assertTrue($doc->model()->journal()->isEmpty());
        }
    }

    public function testFormattingIncludesPendingChangesAndPreservesTheBaseline(): void
    {
        $original = "# Title\n\n* Item\n";
        $doc = Markdown::github()->fromString($original);
        $title = $doc->title();
        self::assertNotNull($title);
        $title->insertAfter("## Next.\n");
        $expected = "# Title\n\n## Next\n\n- Item\n";
        self::assertSame($doc, $doc->format());
        self::assertSame($doc, $doc->fix(LintConfig::none()->withRule('heading-punctuation')));
        self::assertSame($expected, $doc->toMarkdown());
        self::assertEquals(Diff::between($original, $expected), $doc->diff());
        self::assertSame(Markdown::github()->toHtml($expected), $doc->toHtml());
    }

    public function testAnExistingModelQueriesTheUpdatedCodeBlockAfterFix(): void
    {
        $doc = Markdown::github()->fromString("~~~\nhello\n~~~\n");
        $model = $doc->model();
        self::assertInstanceOf(ParsedDocumentModel::class, $model);
        $block = $doc->codeBlocks()->first();
        self::assertNotNull($block);
        $kind = $block->kind();

        $doc->fix(LintConfig::none()->withRule('require-code-block-language', options: new RequireCodeBlockLanguageOptions('text')));

        self::assertSame($model, $doc->model());
        self::assertFalse($block->exists());
        $matches = [...$model->queryHandles([$kind])];
        self::assertCount(1, $matches);
        self::assertInstanceOf(CodeBlock::class, $matches[0]);
        self::assertSame('text', $matches[0]->language());
        self::assertSame("hello\n", $matches[0]->code());
    }

    public function testAPlanCannotOverwriteAnEditMadeDuringAnalysis(): void
    {
        $doc = Markdown::github()->fromString("# First.\n");
        $model = $doc->model();
        self::assertInstanceOf(ParsedDocumentModel::class, $model);
        $report = $doc->lint(LintConfig::none()->withRule('heading-punctuation'));
        $fix = $report->problems[0]->fix;
        self::assertNotNull($fix);
        $doc->title()?->rename('Second');

        try {
            $model->applyFixPlan(new FixPlan([$fix]), $report->source);
            self::fail('Expected stale plan to be rejected.');
        } catch (PatchConflictException) {
            self::assertSame("# Second\n", $doc->toMarkdown());
        }
    }

    public function testForeignModelsStillSupportAnEmptyFixAndFormatPass(): void
    {
        $model = self::createStub(DocumentModel::class);
        $journal = new InMemoryEditJournal();
        $model->method('source')->willReturn(Markdown::github()->fromString("text\n")->model()->source());
        $model->method('journal')->willReturn($journal);
        $doc = self::createStub(MarkdownDocument::class);
        $doc->method('model')->willReturn($model);

        self::assertSame($doc, (new LintFixer(LintConfig::none()))->fix($doc));
        self::assertSame($doc, (new DocumentFormatRunner($doc, new MarkdownStyle(), []))->apply());
        self::assertTrue($journal->isEmpty());
    }

    public function testFailedOutputParsePreservesPendingEdits(): void
    {
        $doc = Markdown::github()->fromString('# Title', new ParseOptions(maxSourceBytes: 7));
        $current = $doc->title()?->rename('Hello');
        try {
            $doc->fix(LintConfig::none()->withRule('final-newline'));
            self::fail('The trailing newline exceeds the configured byte limit.');
        } catch (SourceSizeLimitException) {
            self::assertTrue($current?->exists());
            self::assertSame('# Hello', $doc->toMarkdown());
            self::assertTrue($doc->hasChanges());
            self::assertEquals(Diff::between('# Title', '# Hello'), $doc->diff());
        }
    }

    public function testDiffAndSaveUseTheLastSuccessfulWriteAcrossBatches(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'alto-markdown-');
        self::assertIsString($path);
        $original = "# Title.\r\n\r\n* Item\r\n";
        file_put_contents($path, $original);
        try {
            $doc = Markdown::github()->open($path);
            $doc->fix(LintConfig::none()->withRule('heading-punctuation'))->format();
            $doc->title()?->rename('Updated');
            $expected = "# Updated\r\n\r\n- Item\r\n";
            self::assertSame($expected, $doc->toMarkdown());
            self::assertEquals(Diff::between($original, $expected), $doc->diff());

            file_put_contents($path, 'external edit');
            try {
                $doc->save(new SaveOptions(compareBeforeWrite: true));
                self::fail('Expected file conflict.');
            } catch (FileConflictException) {
                self::assertSame('external edit', file_get_contents($path));
                self::assertTrue($doc->hasChanges());
                self::assertEquals(Diff::between($original, $expected), $doc->diff());
            }

            $doc->saveAs($path . '.copy');
            self::assertSame($expected, file_get_contents($path . '.copy'));
            self::assertFalse($doc->hasChanges());
            self::assertTrue($doc->diff()->isEmpty());
            $doc->title()?->rename('Again');
            self::assertEquals(Diff::between($expected, $doc->toMarkdown()), $doc->diff());
        } finally {
            @unlink($path . '.copy');
            @unlink($path);
        }
    }
}
