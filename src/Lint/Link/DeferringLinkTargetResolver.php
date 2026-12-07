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
 * A resolver that may answer anchor checks later, outside the linter: when
 * documents are linted in separate processes, or when a cached result is
 * reused, the anchors of the other files are not known while a document is
 * linted.
 *
 * no-dead-cross-file-anchors offers each check to defer() before it asks
 * for the anchors. A deferred check reports nothing in the lint report:
 * the caller answers it with AnchorCheck::problemFor().
 *
 * @author Simon André <smn.andre@gmail.com>
 */
interface DeferringLinkTargetResolver extends LinkTargetResolver
{
    /**
     * Keep the check to answer it later, and return true; or return false
     * to let the rule answer it now with anchors().
     */
    public function defer(AnchorCheck $check): bool;
}
