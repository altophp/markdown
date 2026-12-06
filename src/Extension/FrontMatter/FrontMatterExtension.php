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

namespace Alto\Markdown\Extension\FrontMatter;

use Alto\Markdown\Extension\AbstractExtension;
use Alto\Markdown\Extension\NodeKindBindings;
use Alto\Markdown\Node\Kind\NodeKind;
use Alto\Markdown\Parser\Block\FrontMatterParser;
use Alto\Markdown\Profile\Feature;

/**
 * Opaque front matter block: a document-level convention, not Markdown syntax.
 *
 * Front matter is not in the published GFM spec. The github profile accepts
 * any terminated `---` or `+++` block at the document start. The gfm profile
 * runs in metadata-only mode: the block must start with a YAML or TOML key,
 * so the specification's `---` examples keep their CommonMark meaning. The
 * parser does not decode YAML or TOML and must not depend on a parser for
 * either (SPEC section 11.7).
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class FrontMatterExtension extends AbstractExtension
{
    public const string BLOCK_KIND = 'frontmatter:block';

    /**
     * @param list<NodeKind> $nodeKinds
     */
    public function __construct(
        private readonly ?NodeKind $blockKind = null,
        array $nodeKinds = [],
        private readonly bool $metadataOnly = false,
    ) {
        parent::__construct(
            'frontmatter',
            [Feature::FrontMatter],
            ['block'],
            $nodeKinds,
        );
    }

    public function blockConstructs(): array
    {
        return null === $this->blockKind ? [] : [new FrontMatterParser($this->blockKind->id, $this->metadataOnly)];
    }

    public function bindNodeKinds(NodeKindBindings $bindings): self
    {
        return new self(
            $bindings->get(self::BLOCK_KIND),
            $bindings->all(),
            $this->metadataOnly,
        );
    }
}
