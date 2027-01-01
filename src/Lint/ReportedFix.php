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
use Alto\Markdown\DocumentModel;
use Alto\Markdown\Exception\PatchConflictException;
use Alto\Markdown\Operation\Operation;
use Alto\Markdown\Operation\SourcePatch;
use Alto\Markdown\Source\SourceDocument;

/**
 * A retained report can outlive its source or refer to a detached edit.
 * Its offsets must never be applied to another revision.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class ReportedFix implements Operation
{
    public function __construct(
        private Operation $operation,
        private SourceDocument $source,
    ) {}

    public function describe(): string
    {
        return $this->operation->describe();
    }

    public function assertApplicableTo(DocumentModel $model): void
    {
        if ($model instanceof ParsedDocumentModel && !$model->hasSource($this->source)) {
            throw new PatchConflictException('The lint fix belongs to another document revision.');
        }
    }

    public function apply(DocumentModel $model): void
    {
        $this->assertApplicableTo($model);
        $this->operation->apply($model);
    }

    public function toPatch(DocumentModel $model): ?SourcePatch
    {
        return $this->operation->toPatch($model);
    }
}
