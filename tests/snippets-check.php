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

use Alto\Markdown\Tests\Snippets\SnippetChecker;

require dirname(__DIR__) . '/vendor/autoload.php';

$arguments = $_SERVER['argv'] ?? [];
$paths = [];

foreach (is_array($arguments) ? array_slice($arguments, 1) : [] as $argument) {
    if (is_string($argument)) {
        $paths[] = $argument;
    }
}

exit(new SnippetChecker(dirname(__DIR__), STDOUT, STDERR)->run($paths));
