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

namespace Alto\Markdown\Tests\Lint\Link;

/**
 * A temporary project directory, removed by tearDown().
 */
trait LinkFixture
{
    private string $root = '';

    protected function tearDown(): void
    {
        if ('' !== $this->root) {
            self::remove($this->root);
            $this->root = '';
        }
    }

    /**
     * @param array<string, string> $files relative path => contents; a path ending with "/" is a directory
     */
    private function project(array $files): string
    {
        $this->root = (string) realpath(sys_get_temp_dir()) . '/alto-markdown-links-' . bin2hex(random_bytes(6));

        foreach ($files as $path => $contents) {
            $absolute = $this->root . '/' . $path;

            if (str_ends_with($path, '/')) {
                @mkdir($absolute, 0o777, true);

                continue;
            }

            @mkdir(\dirname($absolute), 0o777, true);
            file_put_contents($absolute, $contents);
        }

        @mkdir($this->root, 0o777, true);

        return $this->root;
    }

    private static function remove(string $path): void
    {
        if (is_dir($path) && !is_link($path)) {
            foreach ((array) scandir($path) as $name) {
                if ('.' !== $name && '..' !== $name) {
                    self::remove($path . '/' . $name);
                }
            }

            rmdir($path);

            return;
        }

        @unlink($path);
    }
}
