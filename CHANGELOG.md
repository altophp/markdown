# CHANGELOG

## [Unreleased]

### Changed

- Query and edit links and images in GFM and GitHub table cells.
  Document statistics now count these links and images.

## [0.10.1] - 2027-01-01

### Fixed

- Lint and format the latest edits. Fixes to renamed or inserted headings
  now leave unrelated paragraphs intact.
- Keep HTML, queries, statistics and lint reports in sync after `fix()` and
  `format()`. Fetch node handles again when either method changes the source.

## [0.10.0] - 2026-12-29

### Changed

- `format()` wraps paragraphs at 80 columns by default and removes indentation
  that Markdown ignores. Hard breaks, code spans, inline HTML, images,
  autolinks and link destinations stay intact. Set `wrapWidth: 0` on
  `MarkdownStyle` to disable wrapping and `normalizeParagraphIndent: false`
  to keep indentation.
- `LintConfig::recommended()` checks paragraph layout, spacing, list markers,
  links, image descriptions, code fences, tables and front matter. Enable
  `require-title` and `no-duplicate-headings` explicitly to keep those checks.
  The `paragraph-layout` rule checks indentation by default. Set its
  `width` option to check wrapping too.
- `require-code-block-language` reports a missing language without applying
  a fix unless you configure `default-language`.
- The GFM profile recognizes leading YAML and TOML front matter.
  `single-h1` and `require-title` count a non-empty front matter title.
- Composer now requires the `ctype` and `mbstring` extensions.

### Added

- Configure linting with `LintConfig::none()`, `all()` and `select()`.
  Set severity and options per rule with `withRule()`. Inspect rule
  descriptions, examples and option schemas through `LintRuleMetadata`.
- Check relative links, image files and cross-file anchors by passing a
  `LinkContext` to `Linter::lint()`. Reuse a `FilesystemLinkTargetResolver`
  across documents to share file lookups and anchor indexes.
- Check reference definitions, heading style, lists, line lengths, inline
  HTML and front matter keys. Automatic fixes can close fences, fill short
  table rows and remove duplicate front matter keys with identical values.
- Get one-based line numbers and Unicode code point columns with
  `SourceDocument::position()` and `span()`. Export diagnostics with ranges,
  severities and fixability using `LintReport::toArray()`.
- Choose compact or aligned tables with `MarkdownStyle::$tableStyle`.
  Control trailing spaces and fence spacing with `removeTrailingSpaces`
  and `normalizeFenceInfoSpacing`.

### Fixed

- Preserve reference definitions, adjacent lists and escaped punctuation in
  normalized Markdown. Respect the configured ordered list delimiter.
- Preserve indentation, fence length and line endings when replacing code.
  Keep combined block edits and edits to the last section in the output.
- Apply disjoint source patches without an order-dependent conflict when
  `format()` follows `fix()`.
- Traverse inline nodes in document order without reporting consumed delimiters.
  Resolve escapes and entities in links, titles and fence info strings once.
- Match GitHub heading slugs more closely and recognize HTML anchor targets.
  Preserve destinations when fixing bare URLs.
- Render marker-only alerts, empty code block titles and invalid tab titles
  without losing content or adding empty captions.

### Performance

- Reuse the default CommonMark, GFM and GitHub factories across calls.
  Build the heading anchor index once per document revision and skip lint
  rules for unrelated node kinds.

## [0.9.0] - 2026-08-07

- Initial release.

[0.10.1]: https://github.com/altophp/markdown/compare/v0.10.0...v0.10.1
[0.10.0]: https://github.com/altophp/markdown/compare/v0.9.0...v0.10.0
[0.9.0]: https://github.com/altophp/markdown/releases/tag/v0.9.0
