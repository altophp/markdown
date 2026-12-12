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

/*
 * Writes the rule reference from the rule registry:
 *
 *   php tests/rules-doc.php          write docs/quality/rules.md and docs/quality/rules/*.md
 *   php tests/rules-doc.php --check  exit 1 when a page is missing, stale or extra
 */

use Alto\Markdown\Tests\Docs\RuleDocs;

require dirname(__DIR__) . '/vendor/autoload.php';

$root = dirname(__DIR__);
$check = in_array('--check', is_array($_SERVER['argv'] ?? null) ? $_SERVER['argv'] : [], true);
$files = new RuleDocs()->files();
$stale = [];

foreach ($files as $path => $contents) {
    $current = is_file($root . '/' . $path) ? file_get_contents($root . '/' . $path) : null;

    if ($current === $contents) {
        continue;
    }

    $stale[] = $path;

    if (!$check) {
        @mkdir(dirname($root . '/' . $path), 0o777, true);
        file_put_contents($root . '/' . $path, $contents);
    }
}

$pages = glob($root . '/' . RuleDocs::DIRECTORY . '/*.md');

foreach (false === $pages ? [] : $pages as $file) {
    $path = RuleDocs::DIRECTORY . '/' . basename($file);

    if (!isset($files[$path])) {
        $stale[] = $path;

        if (!$check) {
            unlink($file);
        }
    }
}

if ($check && [] !== $stale) {
    fwrite(STDERR, "Rule docs are out of date, run php tests/rules-doc.php:\n- " . implode("\n- ", $stale) . "\n");

    exit(1);
}

fwrite(STDOUT, ($check ? 'Rule docs are up to date' : (\count($stale) . ' rule doc files written')) . ' (' . \count($files) . " files).\n");
