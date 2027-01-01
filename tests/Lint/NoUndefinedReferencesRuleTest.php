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
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\LintSeverity;
use Alto\Markdown\Lint\Options\NoUndefinedReferencesOptions;
use Alto\Markdown\Lint\RuleRegistry;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NoUndefinedReferencesRuleTest extends TestCase
{
    public function testFullCollapsedAndImageReferencesAreReported(): void
    {
        $source = "[a][nope] [b][] ![img][gone] [ok][def] [def][] [Def]\n\n[def]: /x\n";

        self::assertSame(
            [
                ['[a][nope]', 'Reference "nope" is not defined.'],
                ['[b][]', 'Reference "b" is not defined.'],
                ['![img][gone]', 'Reference "gone" is not defined.'],
            ],
            self::problems($source),
        );
    }

    public function testShortcutFormIsSkippedByDefault(): void
    {
        self::assertSame([], self::problems("See [note] and [x].\n"));
    }

    public function testShortcutFormIsReportedWithTheOption(): void
    {
        $options = new NoUndefinedReferencesOptions(shortcutSyntax: true);

        self::assertSame(
            [['[note]', 'Reference "note" is not defined.']],
            self::problems("See [note], [x] and [X] but not [def].\n\n[def]: /x\n", $options),
        );
    }

    public function testGitHubAlertMarkersAreNotShortcutReferences(): void
    {
        $options = new NoUndefinedReferencesOptions(shortcutSyntax: true, ignoredLabels: []);

        self::assertSame([], self::problems("> [!note]\n> Body\n\n> [!TiP]\n> Body\n", $options));
    }

    public function testTaskListMarkersAreNotReported(): void
    {
        $options = new NoUndefinedReferencesOptions(shortcutSyntax: true, ignoredLabels: []);

        self::assertSame([], self::problems("- [ ] todo\n- [x] done\n", $options));
    }

    public function testIgnoredLabelsMatchLikeCommonMarkLabels(): void
    {
        $options = new NoUndefinedReferencesOptions(ignoredLabels: ['Some  Label']);

        self::assertSame(
            [['[b][other]', 'Reference "other" is not defined.']],
            self::problems("[a][some label] [b][other]\n", $options),
        );
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function notReferences(): iterable
    {
        yield 'code span' => ["`[a][b]`\n"];
        yield 'autolink' => ["<https://example.com/[a][b]>\n"];
        yield 'escaped brackets' => ["\\[a\\]\\[b\\] and [a\\][b\\]\n"];
        yield 'inline link' => ["[a](/x)[b](/y)\n"];
        yield 'resolved reference after text' => ["[foo][bar][baz]\n\n[baz]: /u\n"];
        yield 'footnote label' => ["[note][^1]\n"];
        yield 'blank label' => ["[a][ ]\n"];
        yield 'code block' => ["    [a][b]\n"];
        yield 'fenced code' => ["```\n[a][b]\n```\n"];
        yield 'html block' => ["<div>\n[a][b]\n</div>\n"];
        yield 'bracket in collapsed label' => ["[a [b]][]\n"];
    }

    #[DataProvider('notReferences')]
    public function testOtherBracketsAreNotReported(string $source): void
    {
        self::assertSame([], self::problems($source));
    }

    public function testNestedAndMultilineReferences(): void
    {
        self::assertSame(
            [
                ["[**bold**][ref]", 'Reference "ref" is not defined.'],
                ['[a [nested] b][zz]', 'Reference "zz" is not defined.'],
                ["[multi\n> line][lab\n> el]", 'Reference "lab el" is not defined.'],
            ],
            self::problems("[**bold**][ref] and [a [nested] b][zz]\n\n> [multi\n> line][lab\n> el]\n"),
        );
    }

    public function testLabelsFollowCommonMarkLimits(): void
    {
        self::assertSame([], self::problems('[a][' . str_repeat('x', 1000) . "]\n"));
        self::assertSame([['[a][b\\]c]', 'Reference "b\\]c" is not defined.']], self::problems("[a][b\\]c]\n"));
        self::assertSame([], self::problems("[a][b[c]\n[a][bc\n"));
        self::assertSame([['[a][b]', 'Reference "b" is not defined.']], self::problems("\\![a][b]\n"));
    }

    public function testEveryBlockIsCheckedOnce(): void
    {
        self::assertSame(
            [
                ['[a][b]', 'Reference "b" is not defined.'],
                ['[c][d]', 'Reference "d" is not defined.'],
                ['[e][f]', 'Reference "f" is not defined.'],
            ],
            self::problems("# [a][b]\n\n- [c][d]\n\n  > [e][f]\n"),
        );
    }

    public function testMetadataAndOptions(): void
    {
        $registry = new RuleRegistry();
        $metadata = $registry->metadataFor('no-undefined-references');

        self::assertNotNull($metadata);
        self::assertSame(LintSeverity::Error, $metadata->defaultSeverity);
        self::assertFalse($metadata->recommended);
        self::assertSame(['shortcut-syntax', 'ignored-labels'], array_map(static fn($option): string => $option->name, $metadata->options));

        $options = $registry->createOptions('no-undefined-references', ['shortcut-syntax' => true, 'ignored-labels' => ['a']]);
        self::assertInstanceOf(NoUndefinedReferencesOptions::class, $options);
        self::assertTrue($options->shortcutSyntax);
        self::assertSame(['a'], $options->ignoredLabels);
    }

    public function testIgnoredLabelsMustBeStrings(): void
    {
        $this->expectException(InvalidMarkdownArgumentException::class);

        new NoUndefinedReferencesOptions(ignoredLabels: [1]);
    }

    /**
     * @return list<array{string, string}>
     */
    private static function problems(string $source, ?NoUndefinedReferencesOptions $options = null): array
    {
        $document = Markdown::github()->fromString($source);
        $report = $document->lint(LintConfig::none()->withRule('no-undefined-references', options: $options));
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
