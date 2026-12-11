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

use Alto\Markdown\Exception\InvalidMarkdownArgumentException;
use Alto\Markdown\Extension\FrontMatter\FrontMatterDecoder;
use Alto\Markdown\Lint\LintRuleOptions;

/**
 * Options of the require-title rule.
 *
 * `frontMatterTitle` names the front matter key that counts as the document
 * title: a document whose front matter sets it to a non-empty value needs no
 * level 1 heading. Null disables the check, so only a heading counts.
 *
 * Without a decoder the key is found by a line scan: a top-level `key: value`
 * line in `---` front matter, or `key = value` in `+++` front matter. The
 * value is empty when it is blank, `""`, `''`, `~` or `null`. Pass a
 * `frontMatterDecoder` (alto/frontmatter, or any YAML or TOML library) to
 * read the decoded mapping instead; when decoding fails the line scan is used.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class RequireTitleOptions implements LintRuleOptions
{
    /**
     * @param FrontMatterDecoder<mixed>|null $frontMatterDecoder
     */
    public function __construct(
        public ?string $frontMatterTitle = 'title',
        public ?FrontMatterDecoder $frontMatterDecoder = null,
    ) {
        if (null !== $frontMatterTitle && 1 !== preg_match('/^[A-Za-z0-9_][A-Za-z0-9_.-]*$/', $frontMatterTitle)) {
            throw new InvalidMarkdownArgumentException(\sprintf('Front matter title key "%s" must contain only letters, digits, "_", "." and "-".', $frontMatterTitle));
        }
    }
}
