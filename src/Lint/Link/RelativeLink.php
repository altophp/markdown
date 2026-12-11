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
 * A link destination that names a file of the project: no scheme, not a
 * network path ("//host"), and a path before any query or fragment.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class RelativeLink
{
    /**
     * @param string      $path     percent-decoded, without query and fragment
     * @param string|null $query    without "?"
     * @param string|null $fragment percent-decoded, without "#"
     */
    private function __construct(
        public string $path,
        public ?string $query,
        public ?string $fragment,
    ) {}

    /**
     * Null for an empty destination, a fragment or query alone, a URL with
     * a scheme (https:, mailto:, C:), a network path, or a path holding a
     * template placeholder ({{ }}, {% %}, ${ }), replaced before the
     * document is published.
     */
    public static function parse(string $destination): ?self
    {
        if ('' === $destination || str_starts_with($destination, '//') || 1 === preg_match('/^[A-Za-z][A-Za-z0-9+.-]*:/', $destination)) {
            return null;
        }

        $fragment = null;
        $hash = strpos($destination, '#');

        if (false !== $hash) {
            $fragment = rawurldecode(substr($destination, $hash + 1));
            $destination = substr($destination, 0, $hash);
        }

        $query = null;
        $mark = strpos($destination, '?');

        if (false !== $mark) {
            $query = substr($destination, $mark + 1);
            $destination = substr($destination, 0, $mark);
        }

        $path = rawurldecode($destination);

        if ('' === $path || str_contains($path, '{{') || str_contains($path, '{%') || str_contains($path, '${')) {
            return null;
        }

        return new self($path, $query, $fragment);
    }

    /**
     * The absolute path of the target, or null when it is not checked: a
     * path starting with "/" without a root, or a target outside the
     * project root.
     *
     * @param string|null $root directory that paths starting with "/" resolve from, relative to the project root
     */
    public function resolve(LinkContext $context, ?string $root): ?string
    {
        $projectRoot = $context->resolver->root();

        if (str_starts_with($this->path, '/')) {
            if (null === $root) {
                return null;
            }

            $path = LinkPath::normalize($projectRoot . '/' . $root . '/' . $this->path);
        } else {
            $path = LinkPath::normalize(\dirname($context->documentPath) . '/' . $this->path);
        }

        return LinkPath::isWithin($path, $projectRoot) ? $path : null;
    }

    /**
     * Whether a glob pattern matches the path as written ("./" removed);
     * "*" matches any characters, "/" included.
     *
     * @param list<string> $patterns
     */
    public function matchesAny(array $patterns): bool
    {
        $path = str_starts_with($this->path, './') ? substr($this->path, 2) : $this->path;

        foreach ($patterns as $pattern) {
            if (fnmatch($pattern, $path) || fnmatch($pattern, $this->path)) {
                return true;
            }
        }

        return false;
    }
}
