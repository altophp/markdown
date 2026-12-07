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

use Alto\Markdown\DocumentModel;
use Alto\Markdown\Lint\BlockKindFilter;
use Alto\Markdown\Lint\BlockRule;
use Alto\Markdown\Lint\DocumentRule;
use Alto\Markdown\Lint\Engine\RuleEngine;
use Alto\Markdown\Lint\InlineKindFilter;
use Alto\Markdown\Lint\InlineRule;
use Alto\Markdown\Lint\Link\DocumentAnchors;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Linter;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\Options\FrontMatterAllowedKeysOptions;
use Alto\Markdown\Lint\Options\FrontMatterRequiredKeysOptions;
use Alto\Markdown\Lint\Rule\FrontMatterAllowedKeysRule;
use Alto\Markdown\Lint\Rule\FrontMatterKeyStyleRule;
use Alto\Markdown\Lint\Rule\FrontMatterNoDuplicateKeysRule;
use Alto\Markdown\Lint\Rule\FrontMatterRequiredKeysRule;
use Alto\Markdown\Lint\Rule\FrontMatterValidRule;
use Alto\Markdown\Lint\Rule\NoDeadAnchorRule;
use Alto\Markdown\Lint\Rule\NoDeadReferenceDefinitionsRule;
use Alto\Markdown\Lint\Rule\NoDuplicateReferenceDefinitionsRule;
use Alto\Markdown\Lint\Rule\NoEmptyLinksRule;
use Alto\Markdown\Lint\Rule\NoUndefinedReferencesRule;
use Alto\Markdown\Lint\Rule\RequireTitleRule;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Markdown;
use Alto\Markdown\MarkdownDocument;
use Alto\Markdown\Node\Id\InlineNodeId;
use Alto\Markdown\Node\Id\NodeId;
use Alto\Markdown\Node\NodeHandle;
use Alto\Markdown\Operation\EditJournal;
use Alto\Markdown\Parser\Instrumentation;
use Alto\Markdown\Source\LineEnding;
use Alto\Markdown\Source\SourceDocument;
use Alto\Markdown\Source\SourceRange;
use Alto\Markdown\Traversal\BlockEvent;
use Alto\Markdown\Traversal\InlineEvent;
use Alto\Markdown\Traversal\TapeDocumentTraversal;
use PHPUnit\Framework\TestCase;

final class RuleEngineTest extends TestCase
{
    public function testBlockRulesRunInOneTraversalWithoutInlineParsing(): void
    {
        $document = Markdown::github()->fromString(<<<'MD'
            # Title

            Paragraph with [link](https://example.com).
            MD);

        Instrumentation::reset();
        $report = new RuleEngine(rules: [new ParagraphBlockRule()])->run($document->model(), new LintConfig());

        self::assertCount(1, $report);
        self::assertSame('test-paragraph', $report->problems[0]->ruleId);
        self::assertSame(1, Instrumentation::$traversals);
        self::assertSame(0, Instrumentation::$inlineParses);
    }

    public function testInlineRulesOptIntoInlineParsing(): void
    {
        $document = Markdown::github()->fromString(<<<'MD'
            # Title

            Paragraph with `code` and [link](https://example.com).
            MD);

        Instrumentation::reset();
        $report = new RuleEngine(rules: [new CodeSpanInlineRule()])->run($document->model(), new LintConfig());

        self::assertCount(1, $report);
        self::assertSame('test-code-span', $report->problems[0]->ruleId);
        self::assertSame(1, Instrumentation::$traversals);
        self::assertSame(2, Instrumentation::$inlineParses);
    }

    public function testKindFiltersLimitTheEventsARuleReceives(): void
    {
        $document = Markdown::github()->fromString(<<<'MD'
            # Title

            Paragraph with `code` and [link](https://example.com).

            ```php
            echo 1;
            ```
            MD);

        $block = new KindFilteredRule(['fenced-code', 'atx-heading'], ['link']);
        $everything = new KindRecordingRule();
        $none = new KindFilteredRule([], []);

        Instrumentation::reset();
        new RuleEngine(rules: [$block, $everything, $none])->run($document->model(), new LintConfig());

        self::assertSame(['atx-heading', 'fenced-code'], $block->blocks);
        self::assertSame(['link'], $block->inlines);
        self::assertSame(['atx-heading', 'paragraph', 'fenced-code'], $everything->blocks);
        self::assertContains('code-span', $everything->inlines);
        self::assertSame([], $none->blocks);
        self::assertSame([], $none->inlines);
        self::assertSame(1, Instrumentation::$traversals, 'The engine traverses once for all rules');
        self::assertGreaterThan(0, Instrumentation::$inlineParses, 'An inline rule with no kind still parses inline content');
    }

    public function testDocumentRulesDoNotForceTraversal(): void
    {
        $document = Markdown::github()->fromString("# Title\n");

        Instrumentation::reset();
        $report = new RuleEngine(rules: [new DocumentOnlyRule()])->run($document->model(), new LintConfig());

        self::assertCount(1, $report);
        self::assertSame('test-document', $report->problems[0]->ruleId);
        self::assertSame(0, Instrumentation::$traversals);
        self::assertSame(0, Instrumentation::$inlineParses);
    }

    public function testNoDeadAnchorRuleUsesTraversalWithoutLinkHandles(): void
    {
        $document = Markdown::github()->fromString(<<<'MD'
            # Intro

            See [missing](#missing-anchor).
            MD);

        Instrumentation::reset();
        $report = $document->lint((new LintConfig())->withRule('no-dead-anchor'));

        self::assertCount(1, $report);
        self::assertSame('no-dead-anchor', $report->problems[0]->ruleId);
        self::assertSame(1, Instrumentation::$traversals);
        self::assertSame(0, Instrumentation::$linkHandles);
    }

    public function testPublicRulesRunWithoutObjectModelMaterialization(): void
    {
        $document = Markdown::github()->fromString(<<<'MD'
            # Title

            Paragraph with [internal](#title), [external](https://example.com), and `code`.

            ```php
            echo "ok";
            ```

            ```
            echo "missing language";
            ```

                echo "indented";
            MD);

        Instrumentation::reset();
        $report = $document->lint((new LintConfig())
            ->withRule('single-h1')
            ->withRule('no-skipped-heading-levels')
            ->withRule('require-title')
            ->withRule('no-duplicate-headings')
            ->withRule('no-empty-links')
            ->withRule('no-bare-urls')
            ->withRule('no-dead-reference-definitions')
            ->withRule('require-code-block-language')
            ->withRule('prefer-fenced-code-blocks')
            ->withRule('no-trailing-spaces')
            ->withRule('final-newline')
            ->withRule('no-dead-anchor'));

        self::assertSame(
            ['require-code-block-language', 'prefer-fenced-code-blocks', 'final-newline'],
            self::ruleIds($report->problems),
        );
        self::assertSame(1, Instrumentation::$traversals);
        self::assertSame(0, Instrumentation::$nodeHandles);
        self::assertSame(0, Instrumentation::$headingHandles);
        self::assertSame(0, Instrumentation::$linkHandles);
        self::assertSame(0, Instrumentation::$imageHandles);
        self::assertSame(0, Instrumentation::$codeBlockHandles);
        self::assertSame(0, Instrumentation::$sectionHandles);
    }

    public function testParsedOnlyRulesIgnoreOtherDocumentModels(): void
    {
        $model = new NonParsedDocumentModel();
        $context = new RuleContext(new TapeDocumentTraversal(), new LintConfig());
        $event = new InlineEvent(
            $model,
            new NodeId(0, 0),
            new InlineNodeId(0, 1),
            'link',
            new SourceRange(0, 0),
        );

        self::assertSame([], [...(new RequireTitleRule())->checkDocument($model, $context)]);
        self::assertSame([], [...(new NoDeadReferenceDefinitionsRule())->afterTraversal($model, $context)]);
        self::assertSame([], [...(new NoEmptyLinksRule())->inline($event, $context)]);
        self::assertSame([], [...(new NoDuplicateReferenceDefinitionsRule())->checkDocument($model, $context)]);
        self::assertSame([], [...(new NoUndefinedReferencesRule())->inline($event, $context)]);
        self::assertSame([], [...(new NoDeadAnchorRule())->afterTraversal($model, $context)]);

        foreach ([new FrontMatterValidRule(), new FrontMatterNoDuplicateKeysRule(), new FrontMatterRequiredKeysRule(new FrontMatterRequiredKeysOptions(['title'])), new FrontMatterAllowedKeysRule(new FrontMatterAllowedKeysOptions([])), new FrontMatterKeyStyleRule()] as $rule) {
            self::assertSame([], [...$rule->checkDocument($model, $context)]);
        }
    }

    public function testLinterAndAnchorsAcceptOtherDocumentModels(): void
    {
        $model = self::createStub(DocumentModel::class);
        $model->method('source')->willReturn(new SourceDocument("# Title\n", LineEnding::Lf, false));
        $document = self::createStub(MarkdownDocument::class);
        $document->method('model')->willReturn($model);

        self::assertSame([], (new Linter(new LintConfig()))->lint($document)->problems);
        self::assertFalse(DocumentAnchors::fromDocument($document)->has('title'));
    }

    /**
     * @param list<LintProblem> $problems
     *
     * @return list<string>
     */
    private static function ruleIds(array $problems): array
    {
        return array_map(
            static fn(LintProblem $problem): string => $problem->ruleId,
            $problems,
        );
    }
}

final class ParagraphBlockRule implements BlockRule
{
    public function id(): string
    {
        return 'test-paragraph';
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        if ('paragraph' !== $event->kind->name) {
            return;
        }

        yield new LintProblem($this->id(), 'paragraph', $event->range);
    }
}

final class CodeSpanInlineRule implements InlineRule
{
    public function id(): string
    {
        return 'test-code-span';
    }

    public function inline(InlineEvent $event, RuleContext $context): iterable
    {
        if ('code-span' !== $event->kind) {
            return;
        }

        yield new LintProblem($this->id(), 'code span', $event->range);
    }
}

/**
 * Records the block and inline kinds it receives.
 */
class KindRecordingRule implements BlockRule, InlineRule
{
    /**
     * @var list<string>
     */
    public array $blocks = [];

    /**
     * @var list<string>
     */
    public array $inlines = [];

    public function id(): string
    {
        return 'test-kinds';
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        if ('document' !== $event->kind->name) {
            $this->blocks[] = $event->kind->name;
        }

        return [];
    }

    public function inline(InlineEvent $event, RuleContext $context): iterable
    {
        $this->inlines[] = $event->kind;

        return [];
    }
}

final class KindFilteredRule extends KindRecordingRule implements BlockKindFilter, InlineKindFilter
{
    /**
     * @param list<string> $blockKinds
     * @param list<string> $inlineKinds
     */
    public function __construct(
        private readonly array $blockKinds,
        private readonly array $inlineKinds,
    ) {}

    public function blockKinds(): array
    {
        return $this->blockKinds;
    }

    public function inlineKinds(): array
    {
        return $this->inlineKinds;
    }
}

final class DocumentOnlyRule implements DocumentRule
{
    public function id(): string
    {
        return 'test-document';
    }

    public function checkDocument(DocumentModel $model, RuleContext $context): iterable
    {
        yield new LintProblem($this->id(), 'document', new SourceRange(0, 0));
    }
}

final class NonParsedDocumentModel implements DocumentModel
{
    public function generation(): int
    {
        throw new \LogicException('Not used by parsed-only rule guards.');
    }

    public function root(): NodeHandle
    {
        throw new \LogicException('Not used by parsed-only rule guards.');
    }

    public function node(NodeId $id): NodeHandle
    {
        throw new \LogicException('Not used by parsed-only rule guards.');
    }

    public function source(): SourceDocument
    {
        throw new \LogicException('Not used by parsed-only rule guards.');
    }

    public function journal(): EditJournal
    {
        throw new \LogicException('Not used by parsed-only rule guards.');
    }
}
