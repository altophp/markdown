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

use Alto\Markdown\Document\Handle\SectionHandle;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(SectionHandle::class)]
final class LastSectionEditTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideEdits(): iterable
    {
        yield 'append' => ['append', "# Guide\n\nText.\n", "# Guide\n\nText.\n\nMore.\n"];
        yield 'append without final newline' => ['append', "# Guide\n\nText.", "# Guide\n\nText.\n\nMore.\n"];
        yield 'append after a section' => ['append', "# A\n\nx\n\n# Guide\n\nText.\n", "# A\n\nx\n\n# Guide\n\nText.\n\nMore.\n"];
        yield 'append with crlf' => ['append', "# Guide\r\n\r\nText.\r\n", "# Guide\r\n\r\nText.\r\n\r\nMore.\r\n"];
        yield 'replace body' => ['replaceBody', "# Guide\n\nText.\n", "# Guide\n\nMore.\n"];
        yield 'replace body after a section' => ['replaceBody', "# A\n\nx\n\n# Guide\n\nText.\n", "# A\n\nx\n\n# Guide\n\nMore.\n"];
        yield 'replace body with crlf' => ['replaceBody', "# Guide\r\n\r\nText.\r\n", "# Guide\r\n\r\nMore.\r\n"];
        yield 'remove' => ['remove', "# A\n\nx\n\n# Guide\n\nText.\n", "# A\n\nx\n"];
        yield 'remove with crlf' => ['remove', "# A\r\n\r\nx\r\n\r\n# Guide\r\n\r\nText.\r\n", "# A\r\n\r\nx\r\n"];
        yield 'remove the only section' => ['remove', "# Guide\n\nText.\n", ''];
    }

    #[DataProvider('provideEdits')]
    public function testEditingTheLastSectionKeepsOneFinalNewline(string $method, string $source, string $expected): void
    {
        $document = Markdown::github()->fromString($source);
        $section = $document->section('Guide');

        match ($method) {
            'append' => $section->append("More.\n"),
            'replaceBody' => $section->replaceBody("More.\n"),
            default => $section->remove(),
        };

        self::assertSame($expected, $document->toMarkdown());

        $config = LintConfig::none()->withRule('final-newline')->withRule('no-multiple-blank-lines');
        self::assertCount(0, Markdown::github()->fromString($expected)->lint($config)->problems);
    }

    public function testEditingAMiddleSectionKeepsTheBlankLineBeforeTheNext(): void
    {
        $document = Markdown::github()->fromString("# Guide\n\nText.\n\n# Next\n\nEnd.\n");
        $document->section('Guide')->append("More.\n");
        self::assertSame("# Guide\n\nText.\n\nMore.\n\n# Next\n\nEnd.\n", $document->toMarkdown());

        $document = Markdown::github()->fromString("# Guide\n\nText.\n\n# Next\n\nEnd.\n");
        $document->section('Guide')->replaceBody("More.\n");
        self::assertSame("# Guide\n\nMore.\n\n# Next\n\nEnd.\n", $document->toMarkdown());
    }
}
