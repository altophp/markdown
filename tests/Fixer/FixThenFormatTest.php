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

namespace Alto\Markdown\Tests\Fixer;

use Alto\Markdown\Fixer\FixPlan;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;
use Alto\Markdown\Operation\SaveOptions;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(FixPlan::class)]
final class FixThenFormatTest extends TestCase
{
    private const string SOURCE = "* a\n\nText   \n";

    public function testFormatAfterFixAcceptsAnEarlierDisjointPatch(): void
    {
        $document = Markdown::github()->fromString(self::SOURCE);

        $document->fix(LintConfig::recommended());
        $document->format();

        self::assertSame("- a\n\nText\n", $document->toMarkdown());
    }

    public function testFixAndFormatGiveTheSameBytesInEitherOrder(): void
    {
        $fixFirst = Markdown::github()->fromString(self::SOURCE);
        $fixFirst->fix(LintConfig::recommended());
        $fixFirst->format();

        $formatFirst = Markdown::github()->fromString(self::SOURCE);
        $formatFirst->format();
        $formatFirst->fix(LintConfig::recommended());

        self::assertSame($formatFirst->toMarkdown(), $fixFirst->toMarkdown());
    }

    public function testReadmeFlowSavesTheFixedAndFormattedFile(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'alto-markdown-');
        self::assertIsString($path);

        try {
            file_put_contents($path, self::SOURCE);

            $file = Markdown::github()->open($path);
            $config = LintConfig::recommended();

            $file->lint($config);
            $file->fix($config);
            $file->format();

            self::assertTrue($file->hasChanges());
            self::assertNotSame('', $file->diff()->toUnifiedString());
            $file->save(new SaveOptions(compareBeforeWrite: true));

            self::assertSame("- a\n\nText\n", file_get_contents($path));
        } finally {
            @unlink($path);
        }
    }
}
