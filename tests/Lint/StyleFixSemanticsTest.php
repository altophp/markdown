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

use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;
use Alto\Markdown\Tests\Support\MarkdownCorpus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Style fixes change the source, never the rendered HTML, and a second fix
 * pass changes nothing.
 */
final class StyleFixSemanticsTest extends TestCase
{
    /**
     * Documents that exercise every style fix at once.
     */
    private const array DOCUMENTS = [
        "# Title\nText\n- a\n* b\n+ c\n\n\n1. one\n1. two\n3. three\n```\ncode\n\n\n\n```\n| a |\n| - |\n| 1 |\n## Next\n",
        "> # Quote\n> text\n> - a\n>   * b\n>\n>\n> 2. x\n> 5. y\n\n\n\n<div>\n\n\n</div>\n- a\n\n  ```\n  x\n  ```\n  1. a\n  1. b\n",
        "1. a\n1. b\n1. c\n1. d\n1. e\n1. f\n1. g\n1. h\n1. i\n1. j\n   more\n1. k\n\n* * *\n- a\n- * b\n\n---\ntitle\n---\n",
        "---\ntitle: Guide\n---\n# Guide\n    code\n\n\n\n    more\nText\n***\n- a\n\n\n- b\n\n\n  c\n9. x\n10. y\n",
    ];

    /**
     * @param list<string> $rules
     */
    #[DataProvider('styleRules')]
    public function testFixKeepsRenderedHtmlAcrossSpecExamplesAndCorpus(array $rules): void
    {
        $config = new LintConfig($rules);
        $failures = [];

        foreach (self::documents() as $name => $markdown) {
            try {
                $original = Markdown::gfm()->fromString($markdown);
                $html = $original->toHtml();
                $fixed = $original->fix($config)->toMarkdown();

                if ($fixed === $markdown) {
                    continue;
                }

                if ($html !== Markdown::gfm()->fromString($fixed)->toHtml()) {
                    $failures[] = $name . ': rendered HTML changed.';

                    continue;
                }

                if ($fixed !== Markdown::gfm()->fromString($fixed)->fix($config)->toMarkdown()) {
                    $failures[] = $name . ': a second fix pass changed the source.';
                }
            } catch (\Throwable $error) {
                $failures[] = $name . ': ' . $error::class . ': ' . $error->getMessage();
            }
        }

        self::assertSame([], $failures);
    }

    /**
     * @return iterable<string, array{list<string>}>
     */
    public static function styleRules(): iterable
    {
        $rules = ['list-marker-style', 'ordered-list-numbering', 'no-multiple-blank-lines', 'blank-lines-around'];

        foreach ($rules as $rule) {
            yield $rule => [[$rule]];
        }

        yield 'together, with whitespace rules' => [[...$rules, 'no-trailing-spaces', 'final-newline']];
    }

    /**
     * @return iterable<string, string>
     */
    private static function documents(): iterable
    {
        foreach (MarkdownCorpus::commonMarkExamples() as $example) {
            yield 'commonmark-' . $example->example => $example->markdown;
        }

        foreach (MarkdownCorpus::gfmExamples() as $example) {
            yield 'gfm-' . $example->example => $example->markdown;
        }

        foreach (self::DOCUMENTS as $index => $markdown) {
            yield 'document-' . $index => $markdown;
        }

        foreach (MarkdownCorpus::realAndGeneratedDocuments() as $name => $markdown) {
            if ('huge-generated-corpus' !== $name) {
                yield $name => $markdown;
            }
        }
    }
}
