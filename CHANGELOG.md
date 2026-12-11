# CHANGELOG

## [Unreleased]

- Rework documentation.
- Fix inline traversal events: they follow the inline tree in document order
  and no longer report consumed emphasis, strikethrough, and link delimiters
  as text. `DocumentStats` word and character counts no longer include those
  delimiters, and lint rules and extension contexts see the same events.
- Add `SourceLineIndex`, `SourcePosition` and `SourceSpan`: `SourceDocument::position()` and `span()` give 1-based lines and code point columns in O(log n).
- Fix GitHub heading anchors: keep `_`, turn every space into a hyphen without collapsing runs, lowercase instead of case folding (`ß` stays).
- Build the heading anchor index once per document revision: `no-dead-anchor` no longer rebuilds it for every link.
- Add `LintConfig::none()`, `all()`, `select()`, `isEnabled()` and `enabledSeverities()`, with one documented precedence. `withRule()` takes an optional severity and options.
- Check built-in rule ids when a `LintConfig` is built: `UnknownLintRuleException` suggests the closest id, `LintConfigConflictException` reports a rule both enabled and disabled by `select()`.
- `LintConfig::severityFor()` falls back to the rule's default severity.
- Add rule descriptions, examples and option schemas to `LintRuleMetadata`, and `RuleRegistry::assertKnown()`, `assertOptions()` and `createOptions()`.
- The `gfm` profile recognizes leading front matter whose first line is a YAML or TOML key; other `---` blocks keep their CommonMark meaning, so the GFM specification still passes.
- `require-title` accepts a non-empty front matter `title` as the title (`RequireTitleOptions`, key configurable or disabled, optional decoder).
- Add `LintReport::toArray()`, a versioned, file-agnostic structure (`FORMAT_VERSION` 1) with lines, code point columns, end positions, severity and fixability. The linter attaches the linted `SourceDocument` to the report.
- `no-trailing-spaces` and formatting remove spaces at the end of a paragraph's last line: they are not a hard break.
- `final-newline` and formatting remove empty or whitespace-only lines after the final line ending, except inside an unclosed last block. Fixes merge a pure deletion nested in another one instead of reporting a conflict.
- Add the `siblings-only` option to `no-duplicate-headings` (`NoDuplicateHeadingsOptions`): only headings under the same parent heading count as duplicates.
- Add `MarkdownStyle::$tableStyle`: `compact` (default, delimiter row only) or `aligned` (every row padded to the column widths).
- Link destinations, titles and info strings resolve backslash escapes and entity references in one pass: `\&amp;` stays the literal text `&amp;`.
- `no-bare-urls` fixes keep the rendered link: a `www.` address becomes `[www.example.com](http://www.example.com)` instead of `<www.example.com>` (plain text), and an e-mail address that CommonMark autolinks reject becomes a `mailto:` link. The message and description state that the rule applies to GFM extended autolinks only.
- `no-dead-anchor` counts HTML anchors (`id` on any element, `name` on `<a>`) as targets and accepts `#top`. Add `NoDeadAnchorOptions`: `allow` (default `['top']`), `html-anchors` (default `true`), `ignore-case` (default `true`). A lone `#` is no longer reported by this rule.
- `no-empty-links` reports a link whose destination is a lone `#`, and says "Image source" for an image.
- `no-dead-reference-definitions` skips definitions whose destination is `#` (the `[//]: # (comment)` idiom). Add `NoDeadReferenceDefinitionsOptions` with `ignore-comments` (default `true`). The rule is fixable: the fix removes an unused top-level definition when the surrounding lines parse the same without it.
- `require-code-block-language`: `default-language` defaults to `null`, so the problem is reported without a fix unless a language is configured. `prefer-fenced-code-blocks` writes that configured language instead of `text`, and uses a fence longer than any backtick run in the code instead of skipping the fix.
- Add `NoTrailingSpacesOptions` with `hard-break-spaces` (default `2`): the number of trailing spaces accepted as a hard break, or `0` to fix space hard breaks to backslash hard breaks. Hard breaks with another count get their own message. The rule description no longer claims that any two or more spaces are allowed.
- `single-h1` counts a non-empty front matter `title` as the level 1 heading and ignores empty headings. Add `SingleH1Options` (`front-matter-title`, `front-matter-decoder`), read like `RequireTitleOptions`. `require-title` no longer accepts an empty heading as the title.
- Add `MarkdownStyle::$removeTrailingSpaces` and `$normalizeFenceInfoSpacing` (both `true`): the trailing-space and fence-info-spacing formatter passes can be turned off like the others.
- Default severities: `error` for `require-closed-code-fence`, `consistent-table-columns`, `no-empty-links`, `require-image-alt` and `no-dead-anchor`; `warning` for every other rule.
- The `recommended` preset adds `require-image-alt`, `no-empty-links`, `no-dead-reference-definitions`, `require-closed-code-fence`, `consistent-table-columns`, `no-trailing-spaces` and `final-newline`, and drops `require-title` and `no-duplicate-headings`.
- Add the `no-undefined-references` rule (`error`, not in `recommended`): full and collapsed references whose label has no definition. `NoUndefinedReferencesOptions`: `shortcut-syntax` (default `false`) and `ignored-labels` (default `['x']`).
- Add the `no-duplicate-reference-definitions` rule (`warning`, in `recommended`, fixable): a definition whose label is already defined. Repeated comment definitions are skipped.
- `Linter::lint()` takes an optional `LinkContext` (the document path and a `LinkTargetResolver`) for rules that check other files. Add `FilesystemLinkTargetResolver`, which remembers file lookups and anchor indexes for a run and reuses documents added with `addDocument()`, `DocumentAnchors` and `LintRuleMetadata::$crossFile`. Linting without a context is unchanged.
- Add the `no-dead-relative-links` and `no-missing-images` rules (`error`, in `recommended`, need a `LinkContext`): relative links and image sources whose file does not exist. Paths outside the project root or with a template placeholder are skipped. Options: `root` (default `null`, skips paths starting with `/`), `ignore`, `case-sensitive` (default `true`), and for links `extensions` (default `['md', 'markdown']`) and `allow-directories` (default `true`).
- Add the `no-dead-cross-file-anchors` rule (`error`, in `recommended`, needs a `LinkContext`): `other.md#section` where `other.md` has no such heading or HTML anchor. Options `allow`, `html-anchors` and `ignore-case` as for `no-dead-anchor`, plus `root`.

## [0.9.0] - 2026-08-07

- Initial release.

[0.9.0]: https://github.com/altophp/markdown/releases/tag/v0.9.0
