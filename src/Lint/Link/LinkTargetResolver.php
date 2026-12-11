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
 * What the link rules ask about the files around a document: whether a
 * path exists, and which anchors a Markdown file declares. Paths are
 * absolute, with "/" separators and no "." or ".." segment.
 *
 * The rules call it once per link: an implementation should remember its
 * answers, as FilesystemLinkTargetResolver does.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
interface LinkTargetResolver
{
    /**
     * The project root. A link that resolves outside it is not checked,
     * and the root option of a rule is relative to it.
     */
    public function root(): string;

    /**
     * What the path names. With $caseSensitive, every segment below the
     * root must match the name on disk with case, as on a case-sensitive
     * file system, even where the local one ignores case.
     */
    public function kind(string $path, bool $caseSensitive = true): LinkTargetKind;

    /**
     * The anchors of the Markdown file at the path, or null when it cannot
     * be read or parsed.
     */
    public function anchors(string $path): ?DocumentAnchors;
}
