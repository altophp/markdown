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
use Alto\Markdown\Exception\InvalidMarkdownArgumentException;
use Alto\Markdown\Extension\FrontMatter\FrontMatterDecoder;
use Alto\Markdown\Node\FrontMatter;
use Alto\Markdown\Parser\ParseTape;

/**
 * Reads whether the front matter of a document declares its title, for the
 * rules that let a front matter key stand for the level 1 heading.
 *
 * Without a decoder the key is found by a line scan: a top-level
 * `key: value` line in `---` front matter, or `key = value` in `+++` front
 * matter. The value is empty when it is blank, `""`, `''`, `~` or `null`.
 * With a decoder the decoded mapping is read instead; when decoding fails
 * the line scan is used.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class FrontMatterTitle
{
    /**
     * @throws InvalidMarkdownArgumentException when the key has other characters than letters, digits, "_", "." and "-"
     */
    public static function assertKey(?string $key): void
    {
        if (null !== $key && 1 !== preg_match('/^[A-Za-z0-9_][A-Za-z0-9_.-]*$/', $key)) {
            throw new InvalidMarkdownArgumentException(\sprintf('Front matter title key "%s" must contain only letters, digits, "_", "." and "-".', $key));
        }
    }

    /**
     * Whether the document starts with front matter that sets the key to a
     * non-empty value. A null key never matches.
     *
     * @param FrontMatterDecoder<mixed>|null $decoder
     */
    public static function isDeclared(ParsedDocumentModel $model, ?string $key, ?FrontMatterDecoder $decoder = null): bool
    {
        $ordinal = $model->frontMatterOrdinal();

        if (null === $key || ParseTape::NONE === $ordinal) {
            return false;
        }

        $node = $model->node($model->currentNodeId($ordinal));

        return $node instanceof FrontMatter && self::declares($node, $key, $decoder);
    }

    /**
     * @param FrontMatterDecoder<mixed>|null $decoder
     */
    private static function declares(FrontMatter $node, string $key, ?FrontMatterDecoder $decoder): bool
    {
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
