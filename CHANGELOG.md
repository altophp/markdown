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

## [0.9.0] - 2026-08-07

- Initial release.

[0.9.0]: https://github.com/altophp/markdown/releases/tag/v0.9.0
