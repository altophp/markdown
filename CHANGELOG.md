# CHANGELOG

## [Unreleased]

- Reuse the default CommonMark, GFM and GitHub factories across calls.

- Add the `paragraph-indent` formatting pass (`MarkdownStyle::$normalizeParagraphIndent`, on by default): it removes the leading whitespace Markdown ignores on paragraph lines, in quotes and lists included, and keeps the indentation of a line whose first word would otherwise open a block.
- Add the `paragraph-wrap` formatting pass (`MarkdownStyle::$wrapWidth`, `80` by default, `0` to turn it off): it joins the soft line breaks of each paragraph and rewraps it at the width, keeping hard breaks, code spans, inline HTML, images, autolinks and link destinations whole, and never starting a line with a word that would open a block.
- Add the `paragraph-layout` lint rule (style, fixable, recommended): it reports whitespace Markdown ignores at the start of paragraph lines and paragraphs not wrapped at the `width` option (off by default). Its fixes are those of the `paragraph-indent` and `paragraph-wrap` formatting passes.
- Rework documentation. Generate the rule reference (`docs/quality/rules.md`, one page per rule) from the rule registry, with the messages and fixes the rules produce on their examples; `composer qa` checks it is up to date.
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
- `require-title` accepts a non-empty front matter `title` as the title (`RequireTitleOptions`, key configurable or disabled, optional decoder), and skips leading HTML comments.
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
- Add fixes to `require-closed-code-fence` (appends the closing fence of a top-level block at the end of the document), `consistent-table-columns` (appends empty cells to a short row) and `front-matter-no-duplicate-keys` (removes a repeat with the same one-line value). Each keeps the rendered output or the decoded front matter.
- Default severities: `error` for `require-closed-code-fence`, `consistent-table-columns`, `no-empty-links`, `require-image-alt` and `no-dead-anchor`; `warning` for every other rule.
- The `recommended` preset adds `require-image-alt`, `no-empty-links`, `no-dead-reference-definitions`, `require-closed-code-fence`, `consistent-table-columns`, `no-trailing-spaces` and `final-newline`, and drops `require-title` and `no-duplicate-headings`.
- Add the `no-undefined-references` rule (`error`, not in `recommended`): full and collapsed references whose label has no definition. `NoUndefinedReferencesOptions`: `shortcut-syntax` (default `false`) and `ignored-labels` (default `['x']`).
- Add the `no-duplicate-reference-definitions` rule (`warning`, in `recommended`, fixable): a definition whose label is already defined. Repeated comment definitions are skipped.
- `Linter::lint()` takes an optional `LinkContext` (the document path and a `LinkTargetResolver`) for rules that check other files. Add `FilesystemLinkTargetResolver`, which remembers file lookups and anchor indexes for a run and reuses documents added with `addDocument()`, `DocumentAnchors` and `LintRuleMetadata::$crossFile`. Linting without a context is unchanged.
- Add the `no-dead-relative-links` and `no-missing-images` rules (`error`, in `recommended`, need a `LinkContext`): relative links and image sources whose file does not exist. Paths outside the project root or with a template placeholder are skipped. Options: `root` (default `null`, skips paths starting with `/`), `ignore`, `case-sensitive` (default `true`), and for links `extensions` (default `['md', 'markdown']`) and `allow-directories` (default `true`).
- Add the `no-dead-cross-file-anchors` rule (`error`, in `recommended`, needs a `LinkContext`): `other.md#section` where `other.md` has no such heading or HTML anchor. Options `allow`, `html-anchors` and `ignore-case` as for `no-dead-anchor`, plus `root`.
- Add `DeferringLinkTargetResolver` and `AnchorCheck`: `no-dead-cross-file-anchors` offers each check to such a resolver before reading the anchors, so a caller that lints documents in separate processes, or reuses cached results, answers the checks once the anchors of every file are known. Add `DocumentAnchors::headings()` and `html()`. `DocumentAnchors::fromDocument()` walks the document for HTML anchors only when it has an `id` or `name` attribute, not whenever the text contains "id" or "name".
- Add `BlockKindFilter` and `InlineKindFilter`: a lint rule that lists the node kinds it reads is called for those kinds only. The built-in rules declare theirs. `TraversalOptions::$inlineKinds` limits inline events to some kinds.
- Faster linting (about 20% on a 1800-file corpus): rules no longer create a generator for nodes they skip, `no-trailing-spaces` finds trailing whitespace in one scan, block queries walk the tree without one generator per block, and link destinations skip escaping and entity decoding when they need none.
- Add the `list-marker-style` rule (`warning`, in `recommended`, fixable): bullet items must use one marker. `ListMarkerStyleOptions`: `style` (`consistent`, `dash`, `asterisk` or `plus`, default `consistent`).
- Add the `ordered-list-numbering` rule (`warning`, fixable): ordered list items after the first one count up (`ordered`) or repeat the first number (`one`). `OrderedListNumberingOptions`: `style` (default `consistent`, chosen per list).
- Add the `list-indent` rule (`warning`): list items of one list start at the same column, and a nested list starts at the content column of its parent item.
- Add the `max-line-length` rule (`warning`): lines longer than `max` code points. `MaxLineLengthOptions`: `max` (default `80`), `headings` (default `true`), `code-blocks` and `tables` (default `false`), `ignore-urls` (default `true`), `ignore-pattern` (default `null`). Front matter, link reference definitions and HTML blocks are never checked.
- Add the `no-multiple-blank-lines` rule (`warning`, in `recommended`, fixable): more than `max` consecutive blank lines (`NoMultipleBlankLinesOptions`, default `1`) outside code blocks, HTML blocks and front matter.
- Add the `blank-lines-around` rule (`warning`, in `recommended`, fixable between top-level blocks): headings, lists, fenced code blocks and tables need a blank line before and after them. `BlankLinesAroundOptions`: `headings`, `lists`, `fences`, `tables` (default `true`).
- Add the `max-heading-depth` (`max`, default `4`) and `max-heading-length` (`max`, default `60` code points of rendered text, and `per-level`) rules (`warning`).
- Add the `heading-punctuation` rule (`warning`, fixable): a heading must not end with one of `punctuation` (`HeadingPunctuationOptions`, default `.,;:!`).
- Add the `no-emphasis-as-heading` rule (`warning`): a top-level paragraph made of one emphasized line. `NoEmphasisAsHeadingOptions`: `punctuation` (default `.,;:!?`), a line ending with one is not reported.
- Add the `no-inline-html` rule (`warning`): opening tags of inline HTML and HTML blocks whose element is not in `allowed-elements` (`NoInlineHtmlOptions`, default `picture`, `source`, `img`, `br`, `details`, `summary`, `kbd`, `sup`, `sub`). Comments are never reported.
- `require-image-alt` checks `<img>` elements in inline HTML and HTML blocks: each needs a non-empty `alt`, unless it has `aria-hidden="true"`. Add `RequireImageAltOptions` with `html` (default `true`).
- `no-dead-anchor`, `no-dead-relative-links`, `no-missing-images` and `no-dead-cross-file-anchors` check the `href` of `<a>`, and the `src` of `<img>` and `<source>`, in inline HTML and HTML blocks. Each options class takes `html` (default `true`).
- Add front matter lint rules: `front-matter-valid` (error, recommended; checks the line structure, or decodes through `FrontMatterValidOptions::$frontMatterDecoder`), `front-matter-no-duplicate-keys`, `front-matter-required-keys` (`keys`, `require-front-matter`), `front-matter-allowed-keys` (`keys`), `front-matter-key-style` (`style`: snake, kebab or camel) and `front-matter-title-matches-h1` (`key`, `front-matter-decoder`). Add `LintRuleExample::$options`, the option values a rule example is linted with.
- Fix `CodeBlock::replaceCode()`: the fence is one marker longer than the longest backtick run in the new code, and lines inside a block quote or list item keep the container prefix, so `toMarkdown()` and `save()` write a block that parses back the same.
- Fix combined block operations (`moveAfter()` plus `cloneAfter()`, `cloneAfter()` plus `wrap()`): when the edits fall back to a whole-document rewrite, untouched top-level blocks keep their source bytes instead of being re-rendered.
- Fix `Section::append()`, `replaceBody()` and `remove()` on the last section: the document ends with exactly one line ending, in the dominant line ending of the source.
- Generated Markdown (builders, normalized `toMarkdown(new RenderOptions())`) escapes only characters that would start syntax of the profile: inline triggers, block markers at a line start, and extended autolink starts. Periods and commas stay as written.
- Normalized `toMarkdown()` honors `MarkdownStyle::$orderedListDelimiter`.
- Tabs: a group whose first `@tab` has an empty or over-long title stays as written Markdown, and its content reaches the HTML.
- An alert with only its marker renders its title only, and an empty code block title renders no `<figcaption>`.
- `PairedDelimiterExtension` follows the highlight flanking rules: `++ ++` and `++a ++` stay text.
- `HtmlPolicy::allowsUrl()` answers what rendering does: a policy that filters no URL, such as `spec()`, allows every URL.
- Declare `ext-ctype` and `ext-mbstring` in `composer.json`.
- Fix `fix()` then `format()` throwing `PatchConflictException` on disjoint patches: the collision check against journaled patches no longer depends on their order.
- Normalized `toMarkdown()` keeps the source marker of a list next to a list of the same type, as `format()` does, so `1. a` + `2) b` and `- a` + `* b` stay two lists.
- Normalized `toMarkdown()` prints link reference definitions (`[label]: destination "title"`) instead of throwing `RenderException`. It also escapes a `!` right before a link and parentheses in link destinations, so both parse back the same.
- Normalized `toMarkdown()` escapes an inline extension trigger only where the extension would transform the text: with `SmartPunctuationExtension`, a final period stays plain.
- `CodeBlock::replaceCode()` writes the fences and code lines with the dominant line ending of the document, and `code()` reads the new code with LF line endings, as for parsed code.

## [0.9.0] - 2026-08-07

- Initial release.

[0.9.0]: https://github.com/altophp/markdown/releases/tag/v0.9.0
