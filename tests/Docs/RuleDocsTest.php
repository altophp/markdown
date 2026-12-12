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

namespace Alto\Markdown\Tests\Docs;

use PHPUnit\Framework\TestCase;

final class RuleDocsTest extends TestCase
{
    public function testGeneratedRuleDocsAreUpToDate(): void
    {
        $root = \dirname(__DIR__, 2);
        $files = new RuleDocs()->files();

        foreach ($files as $path => $contents) {
            self::assertFileExists($root . '/' . $path, 'Run php tests/rules-doc.php.');
            self::assertSame($contents, file_get_contents($root . '/' . $path), $path . ' is out of date: run php tests/rules-doc.php.');
        }

        $pages = glob($root . '/' . RuleDocs::DIRECTORY . '/*.md');

        self::assertIsArray($pages);

        self::assertCount(\count($files) - 1, $pages, 'A page has no rule: run php tests/rules-doc.php.');
    }
}
