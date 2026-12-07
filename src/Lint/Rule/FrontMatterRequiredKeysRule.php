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
use Alto\Markdown\Lint\Options\FrontMatterRequiredKeysOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Source\SourceRange;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class FrontMatterRequiredKeysRule implements DocumentRule, ConfigurableRule
{
    public function __construct(
        private FrontMatterRequiredKeysOptions $options = new FrontMatterRequiredKeysOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof FrontMatterRequiredKeysOptions ? $options : new FrontMatterRequiredKeysOptions());
    }

    public function id(): string
    {
        return 'front-matter-required-keys';
    }

    public function checkDocument(DocumentModel $model, RuleContext $context): iterable
    {
        if ([] === $this->options->keys || !$model instanceof ParsedDocumentModel) {
            return [];
        }

        $frontMatter = FrontMatterSource::of($model);
        $severity = $context->config->severityFor($this->id());

        if (null === $frontMatter) {
            return $this->options->requireFrontMatter
                ? [new LintProblem($this->id(), \sprintf('Document has no front matter, which must define %s.', self::quoted($this->options->keys)), new SourceRange(0, 0), severity: $severity)]
                : [];
        }

        $defined = array_column(array_map(static fn(FrontMatterKey $key): array => [$key->name], $frontMatter->keys()), 0, 0);
        $problems = [];

        foreach ($this->options->keys as $key) {
            if (!isset($defined[$key])) {
                $problems[] = new LintProblem($this->id(), \sprintf('Front matter is missing the required key "%s".', $key), $frontMatter->openingFence(), severity: $severity);
            }
        }

        return $problems;
    }

    /**
     * @param list<string> $keys
     */
    private static function quoted(array $keys): string
    {
        return implode(', ', array_map(static fn(string $key): string => '"' . $key . '"', $keys));
    }
}
