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
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\Options\NoTrailingSpacesOptions;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class NoTrailingSpacesOptionsTest extends TestCase
{
    public function testDefaultAcceptsExactlyTwoSpacesAsAHardBreak(): void
    {
        $report = Markdown::github()->fromString("A  \nB   \nC \nD\n")->lint(self::config());

        self::assertSame(
            ['Hard break must be exactly 2 trailing spaces.', 'Line must not contain trailing spaces.'],
            array_map(static fn(LintProblem $problem): string => $problem->message, $report->problems),
        );
    }

    /**
     * @return iterable<string, array{int, string, string}>
     */
    public static function fixes(): iterable
    {
        yield 'two by default' => [2, "A  \nB   \nC \nD\n", "A  \nB  \nC\nD\n"];
        yield 'three' => [3, "A  \nB   \nC\n", "A   \nB   \nC\n"];
        yield 'backslash' => [0, "A  \nB   \nC\n", "A\\\nB\\\nC\n"];
        yield 'backslash after a literal backslash' => [0, "A\\  \nB\\\\  \nC\n", "A\\\\\\\nB\\\\\\\nC\n"];
        yield 'backslash in a list and a quote' => [0, "- A  \n  B\n\n> C  \n> D\n", "- A\\\n  B\n\n> C\\\n> D\n"];
        yield 'backslash with crlf' => [0, "A  \r\nB\r\n", "A\\\r\nB\r\n"];
    }

    #[DataProvider('fixes')]
    public function testFixKeepsTheHardBreaks(int $spaces, string $source, string $expected): void
    {
        $config = self::config(new NoTrailingSpacesOptions($spaces));
        $fixed = Markdown::github()->fromString($source)->fix($config)->toMarkdown();

        self::assertSame($expected, $fixed);
        self::assertSame(Markdown::github()->fromString($source)->toHtml(), Markdown::github()->fromString($fixed)->toHtml());
        self::assertTrue(Markdown::github()->fromString($fixed)->lint($config)->isClean());
    }

    public function testOneSpaceIsNotAHardBreakCount(): void
    {
        $this->expectException(InvalidMarkdownArgumentException::class);

        new NoTrailingSpacesOptions(1);
    }

    private static function config(?NoTrailingSpacesOptions $options = null): LintConfig
    {
        return LintConfig::none()->withRule('no-trailing-spaces', options: $options);
    }
}
