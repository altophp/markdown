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

use Alto\Markdown\Exception\InvalidMarkdownArgumentException;

/**
 * Where the linted document lives, and how to look at the files around it.
 * Pass it to Linter::lint() to run the rules that check other files:
 * without it, they report nothing.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class LinkContext
{
    /**
     * The absolute path of the document, normalized.
     */
    public string $documentPath;

    /**
     * @param string $documentPath absolute path of the document; it may not exist on disk, as for the standard input
     */
    public function __construct(
        string $documentPath,
        public LinkTargetResolver $resolver,
    ) {
        if (!str_starts_with(str_replace('\\', '/', $documentPath), '/') && 1 !== preg_match('~^[A-Za-z]:[/\\\\]~', $documentPath)) {
            throw new InvalidMarkdownArgumentException(\sprintf('The document path "%s" must be absolute.', $documentPath));
        }

        $this->documentPath = LinkPath::normalize($documentPath);
    }
}
