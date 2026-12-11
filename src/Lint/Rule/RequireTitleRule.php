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
use Alto\Markdown\Lint\Options\RequireTitleOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Node\FrontMatter;
use Alto\Markdown\Node\NodeHandle;
use Alto\Markdown\Parser\ParseTape;
use Alto\Markdown\Source\SourceRange;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class RequireTitleRule implements DocumentRule, ConfigurableRule
{
    public function __construct(
        private RequireTitleOptions $options = new RequireTitleOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof RequireTitleOptions ? $options : new RequireTitleOptions());
    }

    public function id(): string
    {
        return 'require-title';
    }

    public function checkDocument(DocumentModel $model, RuleContext $context): iterable
    {
        if (!$model instanceof ParsedDocumentModel) {
            return;
        }

        $first = $model->firstChildOrdinal($model->rootNodeId()->ordinal);

        // Front matter is metadata, not document content, so the title is
        // still the first block: the one after it, unless the front matter
        // declares the title itself.
        if (ParseTape::NONE !== $first && $first === $model->frontMatterOrdinal()) {
            if ($this->frontMatterDeclaresTitle($model->node($model->currentNodeId($first)))) {
                return;
            }

            $first = $model->nextSiblingOrdinal($first);
        }

        if (ParseTape::NONE !== $first) {
            $id = $model->currentNodeId($first);

            if (
                ('atx-heading' === $model->nodeKind($id)->name || 'setext-heading' === $model->nodeKind($id)->name)
                && 1 === $model->headingLevel($first)
            ) {
                return;
            }

            $range = $model->range($id);
        } else {
            $range = new SourceRange(0, 0);
        }

        yield new LintProblem(
            $this->id(),
            'Document must start with a top-level heading.',
            $range,
            severity: $context->config->severityFor($this->id()),
        );
    }

    private function frontMatterDeclaresTitle(NodeHandle $node): bool
    {
        $key = $this->options->frontMatterTitle;

        if (null === $key || !$node instanceof FrontMatter) {
            return false;
        }

        $decoder = $this->options->frontMatterDecoder;

        if (null !== $decoder) {
            try {
                $data = $node->decode($decoder);
            } catch (\Exception) {
                $data = null;
            }

            if (\is_array($data)) {
                $value = $data[$key] ?? null;

                return \is_string($value) ? '' !== trim($value) : null !== $value && false !== $value;
            }

            if (null !== $data) {
                return false;
            }
        }

        $separator = '+++' === $node->fence() ? '=' : ':';
        $quoted = preg_quote($key, '/');
        $pattern = '/^(?:' . $quoted . '|"' . $quoted . '"|\'' . $quoted . '\')[ \t]*' . $separator . '(?:[ \t]+(.*))?$/m';

        if (1 !== preg_match($pattern, $node->content(), $match)) {
            return false;
        }

        $value = trim((string) preg_replace('/(?:^|[ \t])#.*$/', '', $match[1] ?? ''));

        return !\in_array($value, ['', '""', "\'\'", '~', 'null', 'Null', 'NULL'], true);
    }
}
