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

namespace Alto\Markdown\Lint\Link;

/**
 * Lexical path operations: no file system access, symbolic links kept.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class LinkPath
{
    private function __construct() {}

    /**
     * "/" separators, no empty, "." or ".." segment, no trailing "/". A
     * ".." above the top is dropped.
     */
    public static function normalize(string $path): string
    {
        $path = str_replace('\\', '/', $path);
        $prefix = '';

        if (1 === preg_match('~^[A-Za-z]:~', $path)) {
            $prefix = substr($path, 0, 2);
            $path = substr($path, 2);
        }

        $segments = [];

        foreach (explode('/', $path) as $segment) {
            if ('' === $segment || '.' === $segment) {
                continue;
            }

            if ('..' === $segment) {
                array_pop($segments);

                continue;
            }

            $segments[] = $segment;
        }

        return $prefix . '/' . implode('/', $segments);
    }

    public static function isWithin(string $path, string $directory): bool
    {
        return $path === $directory || '/' === $directory || str_starts_with($path, rtrim($directory, '/') . '/');
    }
}
