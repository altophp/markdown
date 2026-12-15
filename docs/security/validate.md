# Validate

Each operation checks what its own boundary needs: parsing checks size,
rendering checks output, saving checks the file. Validate input at the
boundary that consumes it.

```php
use Alto\Markdown\Exception\SourceSizeLimitException;
use Alto\Markdown\Markdown;
use Alto\Markdown\Parser\ParseOptions;

try {
    Markdown::github()->fromString(
        str_repeat('x', 2000),
        new ParseOptions(maxSourceBytes: 1000),
    );
} catch (SourceSizeLimitException $exception) {
    echo $exception->getMessage()."\n";
    echo $exception->sourceBytes.' > '.$exception->maxSourceBytes."\n";
}
```

```text
Input contains 2000 bytes, exceeding the configured source limit of 1000 bytes.
2000 > 1000
```

## Bound the input

`Alto\Markdown\Parser\ParseOptions` sets explicit limits. Pass it to
`fromString()`, `open()`, `toHtml()`, or `toInlineHtml()`:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Parser\ParseOptions;

$options = new ParseOptions(
    maxNestingDepth: 64,
    maxSourceBytes: 1_000_000,
    maxBlockCount: 10_000,
    maxInlineCount: 50_000,
    maxReferenceCount: 1_000,
);

$document = Markdown::github()->fromString("# Bounded\n", $options);

echo $document->title()?->text()."\n";
```

```text
Bounded
```

- `maxNestingDepth` defaults to 256 open blocks.
- The four other limits default to `0`, the value of an open limit.
- Each limit has a `with` and a `withUnbounded` method, such as
  `withMaxSourceBytes(int $bytes)` and `withUnboundedSourceBytes()`, that
  return new options.

### Catch limit failures

Every limit failure extends `Alto\Markdown\Exception\ParseLimitException`,
and each subclass names the limit it reached: `SourceSizeLimitException`,
`BlockCountLimitException`, `InlineCountLimitException`,
`ReferenceCountLimitException`, and `NestingLimitException`.
[Errors](../errors.md#parse-limits) lists the values each one exposes.

## Check each boundary

Markdown accepts almost any text, so each question has its own tool:

| Question | Tool |
| --- | --- |
| Is the input small enough? | `ParseOptions` and `ParseLimitException` |
| Is the HTML safe? | [Policies](policies.md) |
| Does the content follow project rules? | [Linting](../quality/linting.md) |
| Are the extensions valid? | Build the factory at startup |
| Did the file change meanwhile? | [`compareBeforeWrite`](../editing/save.md#handle-conflicts) |

Check application permissions before calling Alto, then handle the typed
failure of the operation that consumes the input.

## Application duties

Your application still:

- rejects oversized requests before PHP work begins;
- sets memory and execution limits;
- authorizes paths before `open()` and `saveAs()`;
- validates parent directories, intermediate symbolic links included.

A front matter decoder is trusted application code that Alto calls only from
`decode()`. Apply the limits and safe-loading options of your YAML or TOML
library inside it.

Continue with [Files and resources](files.md).
