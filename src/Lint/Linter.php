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

namespace Alto\Markdown\Lint;

use Alto\Markdown\Document\ParsedDocumentModel;
use Alto\Markdown\Lint\Engine\RuleEngine;
use Alto\Markdown\Lint\Link\LinkContext;
use Alto\Markdown\MarkdownDocument;

/**
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class Linter
{
    public function __construct(
        private LintConfig $config,
    ) {}

    /**
     * @param LinkContext|null $links where the document lives, for the rules
     *                                that check other files (relative links,
     *                                anchors in other documents); without it,
     *                                they report nothing
     */
    public function lint(MarkdownDocument $document, ?LinkContext $links = null): LintReport
    {
        $registry = new RuleRegistry();
        $model = $document->model();
        if ($model instanceof ParsedDocumentModel) {
            $model = $model->forAnalysis();
        }

        $definitions = $model instanceof ParsedDocumentModel
            ? $model->compiledProfile()->lintRules
            : [];
        $rules = $registry->resolveConfigured($this->config, $definitions);

        $report = new RuleEngine(
            rules: $rules->builtIns,
            customRules: $rules->custom,
        )->run($model, $this->config, $links);

        $source = $model->source();
        $problems = $report->problems;
        foreach ($problems as $index => $problem) {
            if (null !== $problem->fix) {
                $problems[$index] = new LintProblem(
                    $problem->ruleId,
                    $problem->message,
                    $problem->range,
                    new ReportedFix($problem->fix, $source),
                    $problem->severity,
                );
            }
        }

        return new LintReport($problems, $source);
    }
}
