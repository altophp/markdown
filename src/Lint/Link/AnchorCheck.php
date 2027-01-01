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

use Alto\Markdown\Lint\LintProblem;

/**
 * A link to an anchor of another Markdown file, with the problem to report
 * when that file has no such anchor. A DeferringLinkTargetResolver keeps
 * it, and answers it once the anchors of every file are known.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class AnchorCheck
{
    /**
     * @param string      $target      the Markdown file, absolute and normalized
     * @param string      $fragment    the fragment, without "#", percent-decoded
     * @param bool        $htmlAnchors whether HTML anchors count as targets
     * @param bool        $ignoreCase  whether the comparison ignores case
     * @param LintProblem $problem     the problem to report when the anchor is missing
     * @param string|null $documentPath the absolute path of the document containing the link
     */
    public function __construct(
        public string $target,
        public string $fragment,
        public bool $htmlAnchors,
        public bool $ignoreCase,
        public LintProblem $problem,
        public ?string $documentPath = null,
    ) {}

    /**
     * The problem, when the anchors are known and do not include the
     * fragment. A file that cannot be read or parsed (null) reports
     * nothing, as when the rule checks it directly.
     */
    public function problemFor(?DocumentAnchors $anchors): ?LintProblem
    {
        if (null === $anchors || $anchors->has($this->fragment, $this->htmlAnchors, $this->ignoreCase)) {
            return null;
        }

        return $this->problem;
    }
}
