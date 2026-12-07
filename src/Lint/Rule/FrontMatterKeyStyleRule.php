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
use Alto\Markdown\Lint\Options\FrontMatterKeyStyleOptions;
use Alto\Markdown\Lint\RuleContext;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class FrontMatterKeyStyleRule implements DocumentRule, ConfigurableRule
{
    private const array NAMES = ['snake' => 'snake_case', 'kebab' => 'kebab-case', 'camel' => 'camelCase'];

    public function __construct(
        private FrontMatterKeyStyleOptions $options = new FrontMatterKeyStyleOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof FrontMatterKeyStyleOptions ? $options : new FrontMatterKeyStyleOptions());
    }

    public function id(): string
    {
        return 'front-matter-key-style';
    }

    public function checkDocument(DocumentModel $model, RuleContext $context): iterable
    {
        $frontMatter = $model instanceof ParsedDocumentModel ? FrontMatterSource::of($model) : null;
        $pattern = FrontMatterKeyStyleOptions::PATTERNS[$this->options->style];
        $problems = [];

        foreach ($frontMatter?->keys() ?? [] as $key) {
            if (1 !== preg_match($pattern, $key->name)) {
                $problems[] = new LintProblem(
                    $this->id(),
                    \sprintf('Front matter key "%s" is not in %s.', $key->name, self::NAMES[$this->options->style]),
                    $key->range,
                    severity: $context->config->severityFor($this->id()),
                );
            }
        }

        return $problems;
    }
}
