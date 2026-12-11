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

namespace Alto\Markdown\Lint\Rule;

use Alto\Markdown\Document\ParsedDocumentModel;
use Alto\Markdown\DocumentModel;
use Alto\Markdown\Lint\ConfigurableRule;
use Alto\Markdown\Lint\DocumentRule;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintRuleOptions;
use Alto\Markdown\Lint\Options\FrontMatterAllowedKeysOptions;
use Alto\Markdown\Lint\RuleContext;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class FrontMatterAllowedKeysRule implements DocumentRule, ConfigurableRule
{
    public function __construct(
        private FrontMatterAllowedKeysOptions $options = new FrontMatterAllowedKeysOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof FrontMatterAllowedKeysOptions ? $options : new FrontMatterAllowedKeysOptions());
    }

    public function id(): string
    {
        return 'front-matter-allowed-keys';
    }

    public function checkDocument(DocumentModel $model, RuleContext $context): iterable
    {
        $allowed = $this->options->keys;

        if (null === $allowed || !$model instanceof ParsedDocumentModel) {
            return [];
        }

        $problems = [];

        foreach (FrontMatterSource::of($model)?->keys() ?? [] as $key) {
            if (\in_array($key->name, $allowed, true)) {
                continue;
            }

            $closest = self::closest($key->name, $allowed);
            $problems[] = new LintProblem(
                $this->id(),
                null === $closest
                    ? \sprintf('Front matter key "%s" is not allowed.', $key->name)
                    : \sprintf('Front matter key "%s" is not allowed (did you mean "%s"?).', $key->name, $closest),
                $key->range,
                severity: $context->config->severityFor($this->id()),
            );
        }

        return $problems;
    }

    /**
     * The allowed key within a small edit distance, if any.
     *
     * @param list<string> $allowed
     */
    private static function closest(string $key, array $allowed): ?string
    {
        $best = null;
        $bestDistance = max(2, intdiv(\strlen($key), 4)) + 1;

        foreach ($allowed as $candidate) {
            $distance = levenshtein(strtolower($key), strtolower($candidate));

            if ($distance < $bestDistance) {
                $best = $candidate;
                $bestDistance = $distance;
            }
        }

        return $best;
    }
}
