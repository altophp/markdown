# Linting

Linting reports structural, link, accessibility, code, and style problems
without changing the document.

## Run the recommended rules

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(
    "# Guide\n\nVisit https://example.com",
);
$report = $document->lint(LintConfig::recommended());

foreach ($report as $problem) {
    echo $problem->ruleId.': '.$problem->message."\n";
}
```

`LintReport` is iterable and countable. `isClean()` means no problem was
reported; `hasErrors()` means at least one problem has error severity. Each
problem carries its rule ID, severity, message, original byte range, and an
optional safe fix.

## Locate problems

Problem ranges are byte offsets. The document source turns them into 1-based
lines and columns:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$document = Markdown::gfm()->fromString("# Café\n\nVoir https://example.com\n");
$report = $document->lint(LintConfig::recommended()->withRule('no-bare-urls'));
$source = $document->model()->source();

foreach ($report as $problem) {
    $span = $source->span($problem->range);

    printf(
        "%d:%d-%d:%d %s\n",
        $span->start->line,
        $span->start->column,
        $span->end->line,
        $span->end->column,
        $problem->message,
    );
}
```

The line index is built once per source, then each lookup is a binary search.
A line ends at `\n`, `\r\n`, or a lone `\r`. Columns count Unicode code
points, not bytes and not grapheme clusters: `é` typed as one precomposed code
point is one column, `e` plus a combining accent is two. The end position is
exclusive. `lineIndex()->utf16Column()` counts UTF-16 code units for protocols
that need them, such as LSP.

## Serialize a report

`toArray()` returns a versioned structure that any frontend can reuse, such
as a JSON reporter or an editor integration. It holds no file path; add your
own:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$report = Markdown::gfm()
    ->fromString("# Guide\n\nSee https://example.com\n")
    ->lint(LintConfig::recommended()->withRule('no-bare-urls'));

echo json_encode(['path' => 'guide.md', ...$report->toArray()], JSON_PRETTY_PRINT);
```

```json
{
    "path": "guide.md",
    "version": 1,
    "problems": [
        {
            "line": 3,
            "column": 5,
            "endLine": 3,
            "endColumn": 24,
            "severity": "warning",
            "ruleId": "no-bare-urls",
            "message": "Bare URL should be an explicit link.",
            "fixable": true
        }
    ],
    "summary": {"problems": 1, "errors": 0, "warnings": 1, "fixable": 1}
}
```

Positions follow [Locate problems](#locate-problems). `version` is
`LintReport::FORMAT_VERSION`; it changes only when a key is removed or changes
meaning. A report built by hand has no source: pass one to `toArray()`.

## Derive a policy

`LintConfig` is immutable. Start from a preset, `none()`, `recommended()`, or
`all()`, then apply changes:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\LintSeverity;
use Alto\Markdown\Lint\Options\RequireCodeBlockLanguageOptions;

$config = LintConfig::recommended()
    ->withRule('no-trailing-spaces', LintSeverity::Warning)
    ->withRule('require-code-block-language', options: new RequireCodeBlockLanguageOptions('text'))
    ->withoutRule('single-h1')
    ->withSeverity('require-title', LintSeverity::Warning);
```

One precedence applies:

1. The preset gives the starting rule set.
2. Changes apply in call order. For one rule, the last change wins.
   `withoutRule()` also drops the rule's severity and options.
3. A severity or options set on a rule that is not enabled are kept, and
   apply once the rule is enabled.
4. An enabled rule runs with its configured severity, else its default
   severity, and with its configured options, else the option defaults.

`select(enable: [...], disable: [...])` applies one configuration source at
once, such as a config file, and throws `LintConfigConflictException` when a
rule is in both lists. Unknown built-in rule ids throw
`UnknownLintRuleException` as soon as the config is built, with the closest
id as a suggestion. Extension rule ids (`extension:rule`) are checked against
the document profile before traversal.
`withRule()` takes an optional severity and options.

## Check links across files

A document alone cannot tell whether `guide.md` or `guide.md#usage` exists.
The rules that check other files read a `LinkContext`: the absolute path of
the document, and a `LinkTargetResolver` that answers what a path names and
which anchors a Markdown file declares. Without a context, these rules report
nothing, and `$document->lint()` works as before.

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Linter;
use Alto\Markdown\Lint\Link\FilesystemLinkTargetResolver;
use Alto\Markdown\Markdown;

$resolver = new FilesystemLinkTargetResolver('/path/to/project');
$linter = new Linter(LintConfig::recommended());
$markdown = Markdown::gfm();

$documents = [];
foreach (['/path/to/project/README.md', '/path/to/project/docs/guide.md'] as $path) {
    $documents[$path] = $markdown->fromString((string) file_get_contents($path));
    $resolver->addDocument($path, $documents[$path]);
}

foreach ($documents as $path => $document) {
    $report = $linter->lint($document, $resolver->context($path));
}
```

`FilesystemLinkTargetResolver` remembers every answer: create one per run and
share it. A document passed to `addDocument()` gives its anchors instead of
the file on disk, so each document is parsed once, and the anchors are those
of the text being linted, such as standard input or fixed text. Other
Markdown files are read and parsed the first time a link asks for their
anchors. A link that resolves outside the project root is never checked.
Implement `LinkTargetResolver` to answer from another source, such as a
virtual file system. `LintRuleMetadata::$crossFile` marks the rules that use
the context.

`no-dead-relative-links` reports a link without a scheme, such as `guide.md`
or `../src/`, whose target does not exist. The path resolves from the
directory of the document, without its query and fragment, percent-decoded.
A path that leaves the project root, or holds a template placeholder (`{{`,
`{%` or `${`), is skipped, and so is a fragment that holds one in the anchor
rules. A path ending with `/` names a directory: a file at that path is
reported. `no-missing-images` does the same for image sources. Their options
(`NoDeadRelativeLinksOptions`, `NoMissingImagesOptions`):

- `root` (default `null`): directory, relative to the project root, that a
  path starting with `/` resolves from. `null` skips these paths: `/` is the
  repository root on GitHub and the site root on a documentation site.
- `extensions` (links only, default `['md', 'markdown']`): tried in order
  when the target does not exist, so `guide` passes when `guide.md` exists.
- `ignore` (default `[]`): glob patterns matched against the path as
  written; `*` also matches `/`.
- `allow-directories` (links only, default `true`): accept a link to a
  directory.
- `case-sensitive` (default `true`): each segment must match the name on
  disk with case, as on Linux and on GitHub, even on a file system that
  ignores case.
- `html` (default `true`): also check the `href` of `<a>` elements, or the
  `src` of `<img>` and `<source>` elements, in inline HTML and HTML blocks.

`no-dead-cross-file-anchors` reports `guide.md#usage` when `guide.md` has no
such heading anchor or HTML anchor. It reads the linked document as
`no-dead-anchor` reads the current one, with the same `allow`,
`html-anchors`, `ignore-case` and `html` options, plus `root` as above. A missing
file is left to `no-dead-relative-links`; a file that is not Markdown, and a
link with a query (`guide.md?plain=1#L10`), are skipped.

## Describe the rules

`RuleRegistry` lists every built-in rule. Each `LintRuleMetadata` carries the
id, category, summary, long description, default severity, the recommended
and fixable flags, the option schema with defaults, and an invalid and valid
example:

```php
use Alto\Markdown\Lint\RuleRegistry;

$registry = new RuleRegistry();

foreach ($registry->metadata() as $rule) {
    echo $rule->id.' '.$rule->category->value.' '.$rule->summary."\n";
}

$rule = $registry->metadataFor('require-code-block-language');

foreach ($rule->options ?? [] as $option) {
    echo $option->name.' ('.$option->type.', default '.var_export($option->default, true).')'."\n";
}
```

Configuration files hold plain values. `createOptions()` turns them into the
rule's typed options, keyed by option name, and rejects unknown names and
wrong types:

```php
use Alto\Markdown\Lint\RuleRegistry;

$options = new RuleRegistry()->createOptions('require-code-block-language', [
    'default-language' => 'text',
]);
```

`require-code-block-language` reports a fence without a language. It fixes
it only when `default-language` is set: the default is `null`, because a
placeholder language would only silence the rule.
`prefer-fenced-code-blocks` writes the same configured language when both
rules are enabled.

`no-trailing-spaces` accepts exactly two trailing spaces as a hard break
inside a paragraph, as markdownlint MD009 does. Another count at a hard break
is reported and fixed to two. Set
`NoTrailingSpacesOptions(hardBreakSpaces: 3)` (`hard-break-spaces: 3`) for
another count, or `0` to report every space hard break and fix it to a
backslash hard break.

`require-title` skips front matter and leading HTML comments, and accepts a
non-empty `title` key in the front matter as the document title. Set `RequireTitleOptions::$frontMatterTitle` to another
key, or to `null` to require a heading. The key is found by a line scan of
top-level `key: value` (YAML) or `key = value` (TOML) lines; pass a
`FrontMatterDecoder`, such as alto/frontmatter, to read the decoded mapping
instead.

`single-h1` reads the same front matter key through `SingleH1Options`
(`front-matter-title`, default `title`, and an optional decoder): when the
front matter sets it, the front matter is the title and every level 1 heading
of the body is reported, as markdownlint MD025 does. An empty heading (`#`)
is a title for neither rule.

`no-duplicate-headings` reports a heading whose text repeats an earlier one
anywhere in the document. With `NoDuplicateHeadingsOptions(siblingsOnly: true)`
(`siblings-only: true` in a configuration file), it only reports headings that
share a parent heading: a changelog can repeat "Fixed" under each version.

`no-dead-anchor` accepts a fragment that matches a heading anchor or an HTML
anchor: the `id` of any element and the `name` of an `<a>` element, in HTML
blocks and inline HTML. `#top` is accepted by default, and a lone `#` is left
to `no-empty-links`. `NoDeadAnchorOptions` sets `allow` (fragments always
accepted, default `['top']`), `htmlAnchors` (`html-anchors`, default `true`),
`ignoreCase` (`ignore-case`, default `true`) and `html` (default `true`),
which also checks the `href` of `<a>` elements in inline HTML and HTML
blocks. Heading anchors are
lowercase, yet GitHub-hosted documents commonly link `#FrameworkBundle` to a
`FrameworkBundle` heading, so matching ignores case by default. Set
`ignore-case: false` to match with case, as a browser does with a plain id.

`no-dead-reference-definitions` skips the comment idiom, a definition whose
destination is `#` (`[//]: # (comment)`), unless
`NoDeadReferenceDefinitionsOptions(ignoreComments: false)`
(`ignore-comments: false`). Its fix removes an unused top-level definition,
but only where the lines around it parse the same without it.

`no-duplicate-reference-definitions` reports a definition whose label is
already defined: CommonMark keeps the first one and ignores the others.
Repeated comment definitions (`[//]: # (comment)`) are skipped. The fix
removes the later definition under the same conditions as the
`no-dead-reference-definitions` fix.

`no-undefined-references` reports a full reference `[text][label]` or a
collapsed reference `[label][]` whose label has no definition: CommonMark
renders it as the bracketed text. The shortcut form `[label]` is checked only
with `NoUndefinedReferencesOptions(shortcutSyntax: true)`
(`shortcut-syntax: true`), since brackets around plain words are common in
prose. `ignored-labels` (default `['x']`) lists labels never reported. The
rule is not in the preset: changelogs prefix entries with component tags such
as `[Form][Validator]`, which are reference syntax meant as text.

`list-marker-style` reports bullet items whose marker differs from the
expected one. `ListMarkerStyleOptions::$style` (`style`) is `consistent` by
default, the marker of the first bullet item of the document, or `dash`,
`asterisk` or `plus`. The fix leaves a marker alone when the change would
merge two adjacent lists, which CommonMark separates by their marker, or turn
a line into a thematic break; the problem is then reported without a fix.

`ordered-list-numbering` checks the numbers after the first item of each
ordered list; the first one is the start of the list and is never reported.
`OrderedListNumberingOptions::$style` (`style`) is `ordered` (1, 2, 3), `one`
(1, 1, 1) or `consistent`, the default, which picks `one` for a list whose
second item repeats the first number and `ordered` otherwise, as markdownlint
MD029. The fix rewrites a number when it keeps its width, or when the item
holds one line: a wider number on a longer item would move its content
column away from the continuation lines.

`list-indent` reports an item whose marker does not start at the column of
the first item of its list (ordered items may instead align the end of
their number), and a nested list that does not start at the content column
of its parent item. It has no fix: moving an item means moving all its
lines.

`max-line-length` reports lines longer than `max` code points (80 by
default). `MaxLineLengthOptions` also sets `headings` (default `true`),
`code-blocks` and `tables` (default `false`): whether the lines of these
blocks are checked. Front matter, link reference definitions and HTML blocks
are never checked. With `ignore-urls` (default `true`), a line is accepted
when its overflow holds no whitespace and ends in a URL, an autolink or a
link destination, as markdownlint MD013 accepts a line that cannot be broken
after the limit. `ignore-pattern` (default `null`) is a PCRE pattern, with
its delimiters, of lines never reported. The rule has no fix.

`no-multiple-blank-lines` reports more than `max` consecutive blank lines (1
by default) and removes the extra ones. Blank lines inside code blocks, HTML
blocks and front matter are content and are skipped, and blank lines at the
end of the document are left to `final-newline`.

`blank-lines-around` requires a blank line between a heading, a list, a
fenced code block or a table and the block before or after it in the same
container, as markdownlint MD022, MD031, MD032 and MD058.
`BlankLinesAroundOptions` turns each kind off: `headings`, `lists`, `fences`
and `tables`, all `true` by default. The first and last blocks of a
container, a block right after the front matter, and a list nested in
another list need none. The fix inserts the blank line between top-level
blocks only: inside a list item, a blank line can turn a tight list into a
loose one, so the problem is reported without a fix.

`max-heading-depth` reports headings deeper than `max` levels
(`MaxHeadingDepthOptions`, default `4`). `max-heading-length` reports a
heading whose rendered text is longer than `max` code points
(`MaxHeadingLengthOptions`, default `60`): markers, emphasis delimiters and
link destinations do not count. `per-level` sets another maximum for some
levels, such as `{"1": 50}`.

`heading-punctuation` reports a heading that ends with one of the
`punctuation` characters (`HeadingPunctuationOptions`, default `.,;:!`), as
markdownlint MD026; a question mark is accepted by default. Only plain text
counts: a heading that ends with a code span, a link, emphasis or an entity
reference (`&amp;`) is not reported. The fix removes the punctuation and the
spaces before it, but not when the punctuation is escaped (`\!`) or is the
whole heading.

`no-emphasis-as-heading` reports a top-level paragraph of one line made of a
single emphasis or strong span of plain text, such as `**Installation**`, as
markdownlint MD036. A line ending with one of the `punctuation` characters
(`NoEmphasisAsHeadingOptions`, default `.,;:!?`) is a sentence and is not
reported.

`no-inline-html` reports each opening tag of inline HTML and HTML blocks
whose element is not in `allowed-elements` (`NoInlineHtmlOptions`), as
markdownlint MD033. The default list accepts the elements Markdown has no
syntax for and that GitHub renders: `picture`, `source`, `img`, `br`,
`details`, `summary`, `kbd`, `sup` and `sub`. Comments and closing tags are
never reported.

`require-image-alt` also checks `<img>` elements in inline HTML and HTML
blocks: each needs a non-empty `alt` attribute, unless it has
`aria-hidden="true"`. Set `RequireImageAltOptions(html: false)`
(`html: false`) to check Markdown images only.

`front-matter-valid` reports front matter that does not decode. Set
`FrontMatterValidOptions::$frontMatterDecoder` (alto/frontmatter, or any YAML or TOML
library) to decode it: an exception is reported at the line that
`getParsedLine()` (symfony/yaml) or a "line N" in its message names, else at
the opening fence, and a value that is not a mapping at the opening fence.
Without a decoder, the rule checks the top-level line structure only: each
top-level line must be a key (`key: value` in `---` front matter,
`key = value` or a table header in `+++` front matter), YAML lines must not
start with a tab, and strings and brackets must be closed. It is the only
front matter rule in the preset.

The other front matter rules read the top-level keys by the same line scan.
`front-matter-no-duplicate-keys` reports a key defined twice: most YAML
decoders keep the last value without a warning.
`front-matter-required-keys` reports each key of `keys` (default `[]`) the
front matter does not define; a document without front matter is accepted
unless `require-front-matter` is `true`. `front-matter-allowed-keys` reports
the keys not in `keys` (default `null`, any key), with the closest allowed
key in the message. `front-matter-key-style` requires `snake` (the default),
`kebab` or `camel` case for top-level keys. `front-matter-title-matches-h1`
compares the first non-empty level 1 heading with the front matter `key`
(default `title`), trimmed and with case; it reports nothing when either is
missing, and reads the value through `front-matter-decoder` when one is set. None of
these rules has a fix.

## Built-in rules

A rule defaults to `error` when the problem breaks the rendered output or
navigation, and to `warning` when it is a matter of style or consistency.
`recommended()` enables the rules that catch broken output, plus style rules
without known false positives.

| Rule | Default severity | Recommended | Fixable |
| --- | --- | --- | --- |
| `require-closed-code-fence` | error | yes | no |
| `consistent-table-columns` | error | yes | no |
| `no-empty-links` | error | yes | no |
| `require-image-alt` | error | yes | no |
| `no-dead-anchor` | error | yes | no |
| `no-dead-relative-links` | error | yes | no |
| `no-missing-images` | error | yes | no |
| `no-dead-cross-file-anchors` | error | yes | no |
| `front-matter-valid` | error | yes | no |
| `single-h1` | warning | yes | no |
| `no-skipped-heading-levels` | warning | yes | no |
| `no-dead-reference-definitions` | warning | yes | yes |
| `no-duplicate-reference-definitions` | warning | yes | yes |
| `no-trailing-spaces` | warning | yes | yes |
| `final-newline` | warning | yes | yes |
| `list-marker-style` | warning | yes | yes |
| `no-multiple-blank-lines` | warning | yes | yes |
| `blank-lines-around` | warning | yes | yes |
| `no-undefined-references` | error | no | no |
| `require-title` | warning | no | no |
| `no-duplicate-headings` | warning | no | no |
| `no-bare-urls` | warning | no | yes |
| `require-code-block-language` | warning | no | when configured |
| `code-fence-info-spacing` | warning | no | yes |
| `prefer-fenced-code-blocks` | warning | no | yes |
| `ordered-list-numbering` | warning | no | yes |
| `list-indent` | warning | no | no |
| `max-line-length` | warning | no | no |
| `max-heading-depth` | warning | no | no |
| `max-heading-length` | warning | no | no |
| `heading-punctuation` | warning | no | yes |
| `no-emphasis-as-heading` | warning | no | no |
| `no-inline-html` | warning | no | no |
| `front-matter-no-duplicate-keys` | warning | no | no |
| `front-matter-required-keys` | warning | no | no |
| `front-matter-allowed-keys` | warning | no | no |
| `front-matter-key-style` | warning | no | no |
| `front-matter-title-matches-h1` | warning | no | no |

`require-title` reports README files that open with badges, and
`no-duplicate-headings` reports changelogs: both stay out of the preset.
`no-dead-relative-links`, `no-missing-images` and
`no-dead-cross-file-anchors` are in the preset, but report nothing without a
[link context](#check-links-across-files).

Continue with [Fixing](fixing.md) to apply attached safe fixes. Use
[Formatting](formatting.md) for syntax style rather than diagnostics.
