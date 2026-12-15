# Errors

Alto throws typed exceptions for recoverable failures, and every one of them
implements `Alto\Markdown\Exception\MarkdownExceptionInterface`.

```php
use Alto\Markdown\Exception\MarkdownExceptionInterface;
use Alto\Markdown\Markdown;
use Alto\Markdown\Parser\ParseOptions;

try {
    Markdown::github()->toHtml(
        str_repeat('Long text. ', 10),
        new ParseOptions(maxSourceBytes: 64),
    );
} catch (MarkdownExceptionInterface $exception) {
    echo $exception::class."\n";
}
```

```text
Alto\Markdown\Exception\SourceSizeLimitException
```

All classes below live in `Alto\Markdown\Exception`. Catch a precise class
where your application has a recovery path, and catch
`MarkdownExceptionInterface` at the boundary where a request, a job, or a
command turns any Alto failure into one application error. Exceptions thrown
by your own callbacks, decoders, and extensions reach you as thrown.

## Parse limits

`ParseLimitException` is the parent of every limit failure. Reject the input,
or retry only with a budget you reviewed.

- `SourceSizeLimitException`: the source is larger than `maxSourceBytes`.
  Exposes `maxSourceBytes` and `sourceBytes`.
- `BlockCountLimitException`: too many blocks. Exposes `maxBlockCount`,
  `attemptedBlockCount`, and `byteOffset`.
- `InlineCountLimitException`: too many inline nodes. Exposes
  `maxInlineCount`, `attemptedInlineCount`, and `byteOffset`.
- `ReferenceCountLimitException`: too many reference definitions. Exposes
  `maxReferenceCount`, `attemptedReferenceCount`, and `byteOffset`.
- `NestingLimitException`: blocks nest deeper than `maxNestingDepth`. The
  message carries the details.

[Validate](security/validate.md) sets the limits.

## Files

`FileException` is the parent of every file failure. Its public `path`
property holds the path you passed.

- `FileReadException`: `open()` met a missing or unreadable path, or a path
  to something other than a regular file. Check authorization, type, existence, and permissions.
- `FileWriteException`: a save failed, the mode bits could not be kept, or the
  target was rejected, such as a symbolic link under `SymlinkPolicy::Reject`.
  Your changes stay pending.
- `FileConflictException`: with `compareBeforeWrite: true`, the file changed
  after `open()`, or `saveAs()` met an existing file. Open the file again and
  reapply the change.

[Save files](editing/save.md) covers the save flow and its options.

## Edits

- `StaleHandleException`: the handle predates a change or a save. Query the
  document again. [Nodes](documents/nodes.md#handle-lifetimes) explains handle
  lifetimes.
- `MissingSectionException`: `rename()`, `append()`, or `prepend()` found no
  heading with that title. Check `exists()`, or create the section with
  `ensure()`. It extends `InvalidMarkdownOperationException`.
- `InvalidMarkdownOperationException`: the operation is unavailable in the
  current state, such as a link rewrite after other edits.
- `PatchConflictException`: pending changes overlap beyond what Alto writes
  safely. Inspect `diff()`, then split the changes across two saves.

## Arguments and configuration

`InvalidMarkdownArgumentException` covers invalid values passed by your code:
an unsupported block for a [rearrange](editing/rearrange.md) operation, a
front matter edit that would close its fence, an invalid code block language,
or an invalid style. Fix the calling code. Its subclasses:

- `UnknownLintRuleException`: a lint rule ID outside the registry. Exposes
  `ruleId` and `suggestion`.
- `LintConfigConflictException`: one rule is both enabled and disabled in
  `LintConfig::select()`. Exposes `ruleId`.
- `UnsupportedDocumentModelException`: a document built outside Alto's
  factories reached an edit.
- `InvalidExtensionException`: see the next section.

## Extensions

`InvalidExtensionException` reports a trusted extension that breaks its
contract. Fix or replace the extension, then rebuild the factory. Build
factories with custom extensions at application startup, so these failures
surface before the first request.

- `DuplicateExtensionException`: the factory has an extension with the same
  name.
- `InvalidBlockResultException` and `InvalidInlineResultException`: a parser
  returned an invalid result.
- `InvalidLintResultException`: a lint rule returned an invalid result.
- `InvalidFormatterResultException`: a formatter pass returned an invalid
  edit.
- `InvalidStatsResultException`: a stats metric returned an infinite or NaN
  float.
- `UnknownNodeKindException`: an extension used a node kind before declaring
  it.

## Rendering

`RenderException`: rendering needs support that is missing, such as the DOM
extension for `HtmlPolicy::curated()`, or received invalid state. Install the
extension or choose another [policy](security/policies.md).

## Resources

`ResourceResolutionException` is the parent of every resource failure from
imports, includes, sources, and embeds. Its public `request` property holds
the failed request.

- `ResourceNotFoundException`: the resolver found nothing at the reference. Report the
  reference or use a fallback.
- `ResourceDeniedException`: a path, symbolic link, type, read, or include
  tree breaks the resource policy. Reject the reference and keep the boundary.
- `ResourceTooLargeException`: the resource exceeds its byte budget. Exposes
  `maxBytes` and `actualBytes`.
- `UnsupportedResourceException`: the file extension or origin is outside the
  resolver's allowlist.

[Files and resources](security/files.md) covers resolvers and their limits.

## Internal failures

`MarkdownInternalException`, `PatchLoweringException`,
`SourcePatchException`, and `SourcePositionException` signal a defect inside
Alto. Report them with the input that triggered them.

Continue with [Security](security.md).
