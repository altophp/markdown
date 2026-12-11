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

namespace Alto\Markdown\Lint\Options;

use Alto\Markdown\Lint\LintRuleOptions;

/**
 * Options of the no-dead-relative-links rule.
 *
 * `root` is the directory that a path starting with "/" resolves from,
 * relative to the project root ("." for the root itself). The default,
 * null, skips these paths: on GitHub "/" is the repository root, on a
 * documentation site it is the site root, and only the project knows which.
 *
 * `extensions` are tried, in order, when the target does not exist:
 * with the default, "guide" passes when "guide.md" exists, as on sites that
 * serve Markdown pages without their extension.
 *
 * `ignore` lists glob patterns matched against the link path as written,
 * without query and fragment; "*" matches any characters, "/" included.
 *
 * `allowDirectories` accepts a link to a directory. `caseSensitive`
 * requires the case of each segment to match the name on disk, as on Linux
 * and on GitHub, even where the local file system ignores case.
 *
 * `html` also checks the `href` of `<a>` elements in inline HTML and HTML
 * blocks.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class NoDeadRelativeLinksOptions implements LintRuleOptions
{
    /**
     * @var list<string>
     */
    public array $extensions;

    /**
     * @var list<string>
     */
    public array $ignore;

    /**
     * @param array<mixed> $extensions extensions tried when the target does not exist, without a dot
     * @param array<mixed> $ignore     glob patterns of link paths never checked
     */
    public function __construct(
        public ?string $root = null,
        array $extensions = ['md', 'markdown'],
        array $ignore = [],
        public bool $allowDirectories = true,
        public bool $caseSensitive = true,
        public bool $html = true,
    ) {
        $this->extensions = array_map(static fn(string $extension): string => ltrim($extension, '.'), StringList::from($extensions, 'Extensions'));
        $this->ignore = StringList::from($ignore, 'Ignore patterns');
    }
}
