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
use Alto\Markdown\Lint\DocumentRule;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\RuleContext;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class FrontMatterNoDuplicateKeysRule implements DocumentRule
{
    public function id(): string
    {
        return 'front-matter-no-duplicate-keys';
    }

    public function checkDocument(DocumentModel $model, RuleContext $context): iterable
    {
        $frontMatter = $model instanceof ParsedDocumentModel ? FrontMatterSource::of($model) : null;
        $problems = [];
        $first = [];

        foreach ($frontMatter?->keys() ?? [] as $key) {
            if (!$key->single) {
                continue;
            }

            if (!isset($first[$key->name])) {
                $first[$key->name] = $key;

                continue;
            }

            $problems[] = new LintProblem(
                $this->id(),
                \sprintf('Front matter key "%s" is already defined on line %d.', $key->name, $model->source()->position($first[$key->name]->range->startOffset)->line),
                $key->range,
                severity: $context->config->severityFor($this->id()),
            );
        }

        return $problems;
    }
}
