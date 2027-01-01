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
use Alto\Markdown\Lint\BlockKindFilter;
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\Options\RequireCodeBlockLanguageOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Operation\SourcePatch;
use Alto\Markdown\Operation\SourcePatchOperation;
use Alto\Markdown\Traversal\BlockEvent;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class PreferFencedCodeBlocksRule implements BlockKindFilter
{
    public function id(): string
    {
        return 'prefer-fenced-code-blocks';
    }

    public function blockKinds(): array
    {
        return ['indented-code'];
    }

    public function enterBlock(BlockEvent $event, RuleContext $context): iterable
    {
        // Decided before the generator: most events are not for this rule,
        // and a generator per event costs on large documents
        if ('indented-code' !== $event->kind->name) {
            return [];
        }

        return $this->checkEnterBlock($event, $context);
    }

    /**
     * @return \Generator<LintProblem>
     */
    private function checkEnterBlock(BlockEvent $event, RuleContext $context): \Generator
    {
        $fix = null;

        if ($event->model instanceof ParsedDocumentModel && $event->depth <= 1) {
            $code = $event->model->codeBlockCode($event->id->ordinal);
            $range = $event->model->codeBlockPatchRange($event->id);
            $fix = new SourcePatchOperation(new SourcePatch(
                $range,
                $this->fenced($code, $this->language($context), $event->model->source()->dominantEol->value),
                $range,
                'convert indented code block to fenced code block',
            ));
        }

        yield new LintProblem(
            $this->id(),
            'Prefer fenced code blocks over indented code blocks.',
            $event->range,
            $fix,
            severity: $context->config->severityFor($this->id()),
        );
    }

    /**
     * The fence is one backtick longer than the longest backtick run in the
     * code, and at least three, so no code line can close it.
     */
    private function fenced(string $code, ?string $language, string $eol): string
    {
        $longest = 2;

        if (false !== preg_match_all('/`+/', $code, $runs)) {
            foreach ($runs[0] as $run) {
                $longest = max($longest, \strlen($run));
            }
        }

        $fence = str_repeat('`', $longest + 1);

        $content = str_replace("\n", $eol, rtrim($code, "\n"));

        return $fence . ($language ?? '') . $eol . $content . $eol . $fence;
    }

    /**
     * The language require-code-block-language would write: its
     * default-language option, when that rule is enabled.
     */
    private function language(RuleContext $context): ?string
    {
        if (!$context->config->isEnabled('require-code-block-language')) {
            return null;
        }

        $options = $context->config->optionsFor('require-code-block-language');

        return $options instanceof RequireCodeBlockLanguageOptions ? $options->defaultLanguage : null;
    }
}
