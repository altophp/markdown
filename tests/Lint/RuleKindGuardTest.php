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

use Alto\Markdown\Formatter\BlockEventCollector;
use Alto\Markdown\Lint\BlockRule;
use Alto\Markdown\Lint\InlineRule;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\NoDeadAnchorOptions;
use Alto\Markdown\Lint\Options\NoDeadCrossFileAnchorsOptions;
use Alto\Markdown\Lint\Options\NoDeadRelativeLinksOptions;
use Alto\Markdown\Lint\Options\NoMissingImagesOptions;
use Alto\Markdown\Lint\Options\RequireImageAltOptions;
use Alto\Markdown\Lint\Rule\ConsistentTableColumnsRule;
use Alto\Markdown\Lint\Rule\FrontMatterTitleMatchesH1Rule;
use Alto\Markdown\Lint\Rule\MaxHeadingDepthRule;
use Alto\Markdown\Lint\Rule\MaxHeadingLengthRule;
use Alto\Markdown\Lint\Rule\NoBareUrlsRule;
use Alto\Markdown\Lint\Rule\NoDeadAnchorRule;
use Alto\Markdown\Lint\Rule\NoDeadCrossFileAnchorsRule;
use Alto\Markdown\Lint\Rule\NoDeadReferenceDefinitionsRule;
use Alto\Markdown\Lint\Rule\NoDeadRelativeLinksRule;
use Alto\Markdown\Lint\Rule\NoDuplicateHeadingsRule;
use Alto\Markdown\Lint\Rule\NoMissingImagesRule;
use Alto\Markdown\Lint\Rule\NoSkippedHeadingLevelsRule;
use Alto\Markdown\Lint\Rule\PreferFencedCodeBlocksRule;
use Alto\Markdown\Lint\Rule\RequireClosedCodeFenceRule;
use Alto\Markdown\Lint\Rule\RequireCodeBlockLanguageRule;
use Alto\Markdown\Lint\Rule\RequireImageAltRule;
use Alto\Markdown\Lint\Rule\SingleH1Rule;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Markdown;
use Alto\Markdown\Traversal\TapeDocumentTraversal;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The engine only passes the kinds a rule declares; called directly with
 * any other event, or with HTML checks turned off, a rule reports nothing.
 */
final class RuleKindGuardTest extends TestCase
{
    #[DataProvider('rules')]
    public function testRulesIgnoreEventsTheyDoNotRead(BlockRule|InlineRule $rule): void
    {
        $model = Markdown::github()->fromString("Text [link](x.md) ![](y.png) <img src=\"z.png\">\n\n<div><img src=\"w.png\"></div>\n")->model();
        $context = new RuleContext(new TapeDocumentTraversal(), new LintConfig());
        $problems = [];

        if ($rule instanceof BlockRule) {
            foreach (BlockEventCollector::collect($model) as $event) {
                array_push($problems, ...$rule->enterBlock($event, $context));
            }
        }

        if ($rule instanceof InlineRule) {
            foreach (BlockEventCollector::collectInlines($model) as $event) {
                if ('image' !== $event->kind || !$rule instanceof RequireImageAltRule) {
                    array_push($problems, ...$rule->inline($event, $context));
                }
            }
        }

        self::assertSame([], $problems);
    }

    /**
     * @return iterable<string, array{BlockRule|InlineRule}>
     */
    public static function rules(): iterable
    {
        yield 'single-h1' => [new SingleH1Rule()];
        yield 'no-skipped-heading-levels' => [new NoSkippedHeadingLevelsRule()];
        yield 'no-duplicate-headings' => [new NoDuplicateHeadingsRule()];
        yield 'require-closed-code-fence' => [new RequireClosedCodeFenceRule()];
        yield 'require-code-block-language' => [new RequireCodeBlockLanguageRule()];
        yield 'prefer-fenced-code-blocks' => [new PreferFencedCodeBlocksRule()];
        yield 'consistent-table-columns' => [new ConsistentTableColumnsRule()];
        yield 'no-bare-urls' => [new NoBareUrlsRule()];
        yield 'no-dead-reference-definitions' => [new NoDeadReferenceDefinitionsRule()];
        yield 'front-matter-title-matches-h1' => [new FrontMatterTitleMatchesH1Rule()];
        yield 'max-heading-depth' => [new MaxHeadingDepthRule()];
        yield 'max-heading-length' => [new MaxHeadingLengthRule()];
        yield 'require-image-alt' => [new RequireImageAltRule(new RequireImageAltOptions(html: false))];
        yield 'no-dead-anchor' => [new NoDeadAnchorRule(new NoDeadAnchorOptions(html: false))];
        yield 'no-dead-relative-links' => [new NoDeadRelativeLinksRule(new NoDeadRelativeLinksOptions(html: false))];
        yield 'no-missing-images' => [new NoMissingImagesRule(new NoMissingImagesOptions(html: false))];
        yield 'no-dead-cross-file-anchors' => [new NoDeadCrossFileAnchorsRule(new NoDeadCrossFileAnchorsOptions(html: false))];
    }
}
