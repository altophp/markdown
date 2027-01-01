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
use Alto\Markdown\Extension\FrontMatter\FrontMatterDecoder;
use Alto\Markdown\Parser\ParseTape;
use Alto\Markdown\Source\SourceRange;

/**
 * The front matter block of a document, read by a line scan for the
 * front-matter-* rules: no YAML or TOML library is needed.
 *
 * `---` front matter is read as YAML: a top-level key is a `key:` line that
 * starts at column 0, quoted or not. `+++` front matter is read as TOML: a
 * top-level key is a `key = value` line before the first table header, and
 * a table header `[name]` defines the key `name`. Lines inside a quoted
 * string or a bracket that spans lines are skipped, and so are indented
 * YAML lines, which belong to the value above them.
 *
 * @internal
 *
 * @author Simon André <smn.andre@gmail.com>
 */
final class FrontMatterSource
{
    private const string YAML_KEY = '/^(?:"((?:[^"\\\\]|\\\\.)*)"|\'((?:[^\']|\'\')*)\'|((?:[^\s#\'"\[\]{},&*!|>%@`?:-]|[?:-](?=\S))[^\r\n]*?))[ \t]*:(?=[ \t]|$)/';

    private const string TOML_KEY_PART = '(?:[A-Za-z0-9_-]+|"(?:[^"\\\\]|\\\\.)*"|\'[^\']*\')';

    /**
     * @var list<FrontMatterKey>|null
     */
    private ?array $keys = null;

    /**
     * @var array{SourceRange, string}|false|null
     */
    private array|false|null $invalid = null;

    /**
     * @var array<string, string> the text after the separator of each single top-level key
     */
    private array $values = [];

    private function __construct(
        public readonly string $fence,
        public readonly SourceRange $range,
        private readonly string $content,
        private readonly int $contentStart,
    ) {}

    /**
     * The front matter of the document, or null when it has none.
     */
    public static function of(ParsedDocumentModel $model): ?self
    {
        $ordinal = $model->frontMatterOrdinal();

        if (ParseTape::NONE === $ordinal) {
            return null;
        }

        $id = $model->currentNodeId($ordinal);
        $range = $model->range($id);

        return new self(substr($model->source()->bytes, $range->startOffset, 3), $range, $model->frontMatterContent($ordinal), $model->frontMatterContentRange($id)->startOffset);
    }

    public function isToml(): bool
    {
        return '+++' === $this->fence;
    }

    /**
     * The opening fence, where problems about the whole block are reported.
     */
    public function openingFence(): SourceRange
    {
        return new SourceRange($this->range->startOffset, $this->range->startOffset + 3);
    }

    /**
     * The line of the content at a 1-based line number, without its line
     * ending, or null when the content has fewer lines.
     */
    public function contentLine(int $number): ?SourceRange
    {
        foreach ($this->lines() as $index => [$offset, $line]) {
            if ($index + 1 === $number) {
                return new SourceRange($this->contentStart + $offset, $this->contentStart + $offset + \strlen($line));
            }
        }

        return null;
    }

    /**
     * @return list<FrontMatterKey>
     */
    public function keys(): array
    {
        $this->scan();

        return $this->keys ?? [];
    }

    /**
     * The first line the scan cannot read, with the reason, or null when
     * every line is read.
     *
     * @return array{SourceRange, string}|null
     */
    public function invalidLine(): ?array
    {
        $this->scan();

        return false === $this->invalid ? null : $this->invalid;
    }

    /**
     * The value of a top-level key as a single-line string, or null when the
     * key is missing or its value is empty, null, multi-line or not a
     * string.
     *
     * @param FrontMatterDecoder<mixed>|null $decoder reads the decoded mapping instead, when it decodes
     */
    public function stringValue(string $key, ?FrontMatterDecoder $decoder = null): ?string
    {
        if (null !== $decoder) {
            try {
                $data = $this->decode($decoder);
            } catch (\Exception) {
                $data = null;
            }

            if (\is_array($data)) {
                $value = $data[$key] ?? null;

                return \is_string($value) && '' !== trim($value) ? $value : null;
            }
        }

        $this->scan();
        $raw = trim($this->values[$key] ?? '');

        if ('' === $raw) {
            return null;
        }

        $value = match ($raw[0]) {
            '"' => 1 === preg_match('/^"((?:[^"\\\\]|\\\\.)*)"/', $raw, $match)
                ? self::decodeEscapes($match[1])
                : null,
            "'" => match (true) {
                $this->isToml() => 1 === preg_match('/^\'([^\']*)\'/', $raw, $match) ? $match[1] : null,
                default => 1 === preg_match('/^\'((?:[^\']|\'\')*)\'/', $raw, $match) ? str_replace("''", "'", $match[1]) : null,
            },
            '|', '>', '[', '{', '&', '*', '!' => null,
            default => trim((string) preg_replace('/(?:^|[ \t])#.*$/', '', $raw)),
        };

        if (null === $value || ('"' !== $raw[0] && "'" !== $raw[0] && \in_array($value, ['~', 'null', 'Null', 'NULL'], true))) {
            return null;
        }

        return '' === trim($value) ? null : $value;
    }

    /**
     * Decodes the content, as FrontMatter::decode() does.
     *
     * @template T
     *
     * @param FrontMatterDecoder<T> $decoder
     *
     * @return T
     */
    public function decode(FrontMatterDecoder $decoder): mixed
    {
        return $decoder->decode($this->content, $this->fence);
    }

    private function scan(): void
    {
        if (null !== $this->keys) {
            return;
        }

        $this->keys = [];
        $this->invalid = false;
        $toml = $this->isToml();
        $inTable = false;
        /** @var array{int, ?string}|null $open bracket depth and open string delimiter of a value that spans lines */
        $open = null;
        $openLine = null;
        // A YAML key with no value on its line may hold a block sequence at column 0.
        $sequenceParent = false;

        foreach ($this->lines() as [$offset, $line]) {
            $range = new SourceRange($this->contentStart + $offset, $this->contentStart + $offset + \strlen($line));

            if (null !== $open) {
                $open = self::follow($line, $open);

                if (0 === $open[0] && null === $open[1]) {
                    $open = null;
                }

                continue;
            }

            $trimmed = ltrim($line, " \t");

            if ('' === $trimmed || '#' === $trimmed[0]) {
                continue;
            }

            if ($toml) {
                if (1 === preg_match('/^(\[\[?)[ \t]*(' . self::TOML_KEY_PART . ')[ \t]*(\.)?/', $trimmed, $match)) {
                    $inTable = true;
                    $start = $range->startOffset + (\strlen($line) - \strlen($trimmed)) + (int) strpos($trimmed, $match[2]);
                    $this->keys[] = new FrontMatterKey(self::unquote($match[2]), new SourceRange($start, $start + \strlen($match[2])), '[' === $match[1] && !isset($match[3]));

                    continue;
                }

                if (1 !== preg_match('/^(' . self::TOML_KEY_PART . ')[ \t]*(\.[ \t]*' . self::TOML_KEY_PART . '[ \t]*)*=(.*)$/', $trimmed, $match)) {
                    $this->invalidate($range, 'Front matter line is not a "key = value" line or a table header.');

                    continue;
                }

                $value = $match[3];

                if (!$inTable) {
                    $start = $range->startOffset + (\strlen($line) - \strlen($trimmed));
                    $this->addKey(self::unquote($match[1]), new SourceRange($start, $start + \strlen($match[1])), '' === $match[2], $value);
                }
            } else {
                if ("\t" === $line[0]) {
                    $this->invalidate($range, 'Front matter line is indented with a tab, which YAML does not accept.');

                    continue;
                }

                if ($trimmed !== $line) {
                    continue;
                }

                if (str_starts_with($line, '? ')) {
                    continue;
                }

                if ($sequenceParent && ('-' === $line || str_starts_with($line, '- '))) {
                    $value = ltrim(substr($line, 1), " \t");
                    if (1 === preg_match(self::YAML_KEY, $value, $item)) {
                        $value = substr($value, \strlen($item[0]));
                    }
                    $state = self::followYaml($value);

                    if (0 !== $state[0] || null !== $state[1]) {
                        $open = $state;
                        $openLine = $range;
                    }

                    continue;
                }

                if (1 !== preg_match(self::YAML_KEY, $line, $match)) {
                    $this->invalidate($range, 'Front matter line is not a "key: value" line.');

                    continue;
                }

                $value = substr($line, \strlen($match[0]));
                $sequenceParent = '' === trim((string) preg_replace('/(?:^|[ \t])#.*$/', '', $value));

                $plain = $match[3] ?? '';

                if ('<<' !== $plain) {
                    $name = match (true) {
                        '"' === $line[0] => self::decodeEscapes($match[1]),
                        "'" === $line[0] => str_replace("''", "'", $match[2] ?? ''),
                        default => $plain,
                    };
                    $written = rtrim(substr($match[0], 0, -1), " \t");
                    $this->addKey($name, new SourceRange($range->startOffset, $range->startOffset + \strlen($written)), true, $value);
                }
            }

            $state = $toml ? self::follow($value, [0, null]) : self::followYaml($value);

            if (0 !== $state[0] || null !== $state[1]) {
                $open = $state;
                $openLine = $range;
            }
        }

        if (null !== $open && null !== $openLine) {
            $this->invalidate($openLine, 'Front matter value opens a string or a bracket that is never closed.');
        }
    }

    private function addKey(string $name, SourceRange $range, bool $single, string $value): void
    {
        $this->keys[] = new FrontMatterKey($name, $range, $single);

        if ($single && !\array_key_exists($name, $this->values)) {
            $this->values[$name] = $value;
        }
    }

    private function invalidate(SourceRange $range, string $message): void
    {
        if (false === $this->invalid) {
            $this->invalid = [$range, $message];
        }
    }

    /**
     * Brackets inside a plain YAML scalar are literal text.
     *
     * @return array{int, ?string}
     */
    private static function followYaml(string $value): array
    {
        $first = ltrim($value, " \t")[0] ?? '';

        return \in_array($first, ['[', '{', '"', "'", '&', '!'], true) ? self::follow($value, [0, null]) : [0, null];
    }

    private static function decodeEscapes(string $value): string
    {
        return preg_replace_callback('/\\\\(?:u[[:xdigit:]]{4}|U[[:xdigit:]]{8}|x[[:xdigit:]]{2}|.)/', static function (array $match): string {
            $escape = $match[0];
            if (2 === \strlen($escape)) {
                return stripcslashes($escape);
            }

            $code = (int) hexdec(substr($escape, 2));
            if ($code > 0x10FFFF || ($code >= 0xD800 && $code <= 0xDFFF)) {
                return $escape;
            }

            return (string) mb_chr($code, 'UTF-8');
        }, $value) ?? $value;
    }

    /**
     * Follows the quotes and brackets of a value: a quote opens a string at
     * the start of a value or after "[", "{", ",", ":" or "=", so that the
     * apostrophe of a plain word does not.
     *
     * @param array{int, ?string} $state bracket depth and open string delimiter
     *
     * @return array{int, ?string}
     */
    private static function follow(string $text, array $state): array
    {
        [$depth, $string] = $state;
        $length = \strlen($text);
        $previous = '';

        for ($i = 0; $i < $length; ++$i) {
            $char = $text[$i];

            if (null !== $string) {
                if (3 === \strlen($string)) {
                    if (substr($text, $i, 3) === $string) {
                        $string = null;
                        $i += 2;
                        $previous = '"';
                    }
                } elseif ('\\' === $char && '"' === $string) {
                    ++$i;
                } elseif ($char === $string) {
                    if ("'" === $char && "'" === ($text[$i + 1] ?? '')) {
                        ++$i;
                    } else {
                        $string = null;
                        $previous = '"';
                    }
                }

                continue;
            }

            if (' ' === $char || "\t" === $char) {
                continue;
            }

            if ('#' === $char && ('' === $previous || ' ' === $text[$i - 1] || "\t" === $text[$i - 1])) {
                break;
            }

            if (('"' === $char || "'" === $char) && \in_array($previous, ['', '[', '{', ',', ':', '='], true)) {
                $string = substr($text, $i, 3) === str_repeat($char, 3) ? str_repeat($char, 3) : $char;
                $i += \strlen($string) - 1;
            } elseif ('[' === $char || '{' === $char) {
                ++$depth;
            } elseif (']' === $char || '}' === $char) {
                $depth = max(0, $depth - 1);
            }

            $previous = $char;
        }

        return [$depth, $string];
    }

    private static function unquote(string $key): string
    {
        return match ($key[0]) {
            '"' => self::decodeEscapes(substr($key, 1, -1)),
            "'" => substr($key, 1, -1),
            default => $key,
        };
    }

    /**
     * @return list<array{int, string}> offset in the content and text of each line, without its line ending
     */
    private function lines(): array
    {
        $lines = [];
        $offset = 0;
        $length = \strlen($this->content);

        while ($offset < $length) {
            $end = $offset + strcspn($this->content, "\r\n", $offset);
            $lines[] = [$offset, substr($this->content, $offset, $end - $offset)];
            $offset = $end + ("\r\n" === substr($this->content, $end, 2) ? 2 : 1);
        }

        return $lines;
    }
}
