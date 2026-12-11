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
use Alto\Markdown\Lint\Options\FrontMatterValidOptions;
use Alto\Markdown\Lint\RuleContext;
use Alto\Markdown\Source\SourceRange;

/**
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final readonly class FrontMatterValidRule implements DocumentRule, ConfigurableRule
{
    public function __construct(
        private FrontMatterValidOptions $options = new FrontMatterValidOptions(),
    ) {}

    public static function fromOptions(?LintRuleOptions $options): self
    {
        return new self($options instanceof FrontMatterValidOptions ? $options : new FrontMatterValidOptions());
    }

    public function id(): string
    {
        return 'front-matter-valid';
    }

    public function checkDocument(DocumentModel $model, RuleContext $context): iterable
    {
        $frontMatter = $model instanceof ParsedDocumentModel ? FrontMatterSource::of($model) : null;

        if (null === $frontMatter) {
            return [];
        }

        if (null === $this->options->frontMatterDecoder) {
            $invalid = $frontMatter->invalidLine();

            return null === $invalid ? [] : [$this->problem($invalid[1], $invalid[0], $context)];
        }

        try {
            $data = $frontMatter->decode($this->options->frontMatterDecoder);
        } catch (\Exception $exception) {
            $line = self::errorLine($exception);
            $range = (null === $line ? null : $frontMatter->contentLine($line)) ?? $frontMatter->openingFence();
            $message = rtrim(trim($exception->getMessage()), '.');

            return [$this->problem('' === $message ? 'Front matter does not decode.' : \sprintf('Front matter does not decode: %s.', $message), $range, $context)];
        }

        if (null !== $data && !\is_array($data)) {
            return [$this->problem('Front matter does not decode to a mapping of keys.', $frontMatter->openingFence(), $context)];
        }

        return [];
    }

    /**
     * The 1-based line of the content the decoder reports, through
     * getParsedLine() (symfony/yaml) or a "line N" in the message.
     */
    private static function errorLine(\Exception $exception): ?int
    {
        if (method_exists($exception, 'getParsedLine')) {
            $line = $exception->getParsedLine();

            if (\is_int($line) && $line > 0) {
                return $line;
            }
        }

        return 1 === preg_match('/\bline (\d+)/i', $exception->getMessage(), $match) ? (int) $match[1] : null;
    }

    private function problem(string $message, SourceRange $range, RuleContext $context): LintProblem
    {
        return new LintProblem($this->id(), $message, $range, severity: $context->config->severityFor($this->id()));
    }
}
