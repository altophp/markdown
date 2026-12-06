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

use Alto\Markdown\Exception\MarkdownExceptionInterface;
use Alto\Markdown\Markdown;
use Alto\Markdown\MarkdownDocument;
use Alto\Markdown\MarkdownFactory;

/**
 * Answers from the file system, and remembers every answer for the life of
 * the object: create one per run, and share it between the documents.
 *
 * A document added with addDocument() is used for its anchors instead of
 * the file on disk, so documents linted in the same run are parsed once,
 * and the anchors are those of the text being linted (after fixes, or read
 * from the standard input). Other Markdown files are read and parsed with
 * the given factory the first time a link asks for their anchors.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class FilesystemLinkTargetResolver implements LinkTargetResolver
{
    private readonly string $root;

    private readonly MarkdownFactory $markdown;

    /**
     * @var array<string, LinkTargetKind>
     */
    private array $kinds = [];

    /**
     * @var array<string, array<string, true>|null>
     */
    private array $listings = [];

    /**
     * Added documents whose anchors were not asked for yet.
     *
     * @var array<string, MarkdownDocument>
     */
    private array $documents = [];

    /**
     * @var array<string, true>
     */
    private array $added = [];

    /**
     * @var array<string, DocumentAnchors|null>
     */
    private array $anchors = [];

    /**
     * @param string               $root     the project root, absolute
     * @param MarkdownFactory|null $markdown parses the files that were not added; GFM by default
     */
    public function __construct(string $root, ?MarkdownFactory $markdown = null)
    {
        $this->root = LinkPath::normalize($root);
        $this->markdown = $markdown ?? Markdown::gfm();
    }

    /**
     * The link context of a document of the project.
     */
    public function context(string $documentPath): LinkContext
    {
        return new LinkContext($documentPath, $this);
    }

    /**
     * Use this document for the anchors of the path, instead of the file.
     */
    public function addDocument(string $path, MarkdownDocument $document): void
    {
        $path = LinkPath::normalize($path);
        $this->documents[$path] = $document;
        $this->added[$path] = true;
        unset($this->anchors[$path], $this->kinds['s' . $path], $this->kinds['i' . $path]);
    }

    public function root(): string
    {
        return $this->root;
    }

    public function kind(string $path, bool $caseSensitive = true): LinkTargetKind
    {
        $path = LinkPath::normalize($path);
        $key = ($caseSensitive ? 's' : 'i') . $path;

        return $this->kinds[$key] ??= $this->lookup($path, $caseSensitive);
    }

    public function anchors(string $path): ?DocumentAnchors
    {
        $path = LinkPath::normalize($path);

        if (\array_key_exists($path, $this->anchors)) {
            return $this->anchors[$path];
        }

        $document = $this->documents[$path] ?? null;
        unset($this->documents[$path]);

        if (null === $document) {
            $bytes = is_file($path) && is_readable($path) ? @file_get_contents($path) : false;

            try {
                $document = false === $bytes ? null : $this->markdown->fromString($bytes);
            } catch (MarkdownExceptionInterface) {
                $document = null;
            }
        }

        return $this->anchors[$path] = null === $document ? null : DocumentAnchors::fromDocument($document);
    }

    private function lookup(string $path, bool $caseSensitive): LinkTargetKind
    {
        if (isset($this->added[$path])) {
            return LinkTargetKind::File;
        }

        $kind = match (true) {
            is_file($path) => LinkTargetKind::File,
            is_dir($path) => LinkTargetKind::Directory,
            default => LinkTargetKind::Missing,
        };

        if (LinkTargetKind::Missing === $kind || !$caseSensitive || !LinkPath::isWithin($path, $this->root) || $path === $this->root) {
            return $kind;
        }

        // Each segment below the root must be listed with the same case
        $directory = $this->root;

        foreach (explode('/', substr($path, \strlen(rtrim($this->root, '/')) + 1)) as $segment) {
            $listing = $this->listings[$directory] ??= self::listing($directory);

            if (null !== $listing && !isset($listing[$segment])) {
                return LinkTargetKind::Missing;
            }

            $directory = rtrim($directory, '/') . '/' . $segment;
        }

        return $kind;
    }

    /**
     * @return array<string, true>|null the names in the directory, or null when it cannot be read
     */
    private static function listing(string $directory): ?array
    {
        $names = @scandir($directory);

        return false === $names ? null : array_fill_keys(array_map(strval(...), $names), true);
    }
}
