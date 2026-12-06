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

namespace Alto\Markdown\Exception;

/**
 * One lint configuration source both enables and disables the same rule.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class LintConfigConflictException extends InvalidMarkdownArgumentException
{
    public function __construct(public readonly string $ruleId)
    {
        parent::__construct(\sprintf('Lint rule "%s" cannot be both enabled and disabled.', $ruleId));
    }
}
