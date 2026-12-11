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
 * A lint configuration names a rule that does not exist.
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class UnknownLintRuleException extends InvalidMarkdownArgumentException
{
    public function __construct(
        public readonly string $ruleId,
        public readonly ?string $suggestion = null,
        string $context = '',
    ) {
        parent::__construct(\sprintf(
            'Unknown lint rule "%s"%s.%s',
            $ruleId,
            '' === $context ? '' : ' ' . $context,
            null === $suggestion ? '' : \sprintf(' Did you mean "%s"?', $suggestion),
        ));
    }
}
