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
            "severity": "error",
            "ruleId": "no-bare-urls",
            "message": "Bare URL should be an explicit link.",
            "fixable": true
        }
    ],
    "summary": {"problems": 1, "errors": 1, "warnings": 0, "fixable": 1}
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
`{%` or `${`), is skipped. `no-missing-images` does the same for image
sources. Their options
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

`no-dead-cross-file-anchors` reports `guide.md#usage` when `guide.md` has no
such heading anchor or HTML anchor. It reads the linked document as
`no-dead-anchor` reads the current one, with the same `allow`,
`html-anchors` and `ignore-case` options, plus `root` as above. A missing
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

`require-title` skips front matter and accepts a non-empty `title` key in it
as the document title. Set `RequireTitleOptions::$frontMatterTitle` to another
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
accepted, default `['top']`), `htmlAnchors` (`html-anchors`, default `true`)
and `ignoreCase` (`ignore-case`, default `true`). Heading anchors are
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
| `single-h1` | warning | yes | no |
| `no-skipped-heading-levels` | warning | yes | no |
| `no-dead-reference-definitions` | warning | yes | yes |
| `no-duplicate-reference-definitions` | warning | yes | yes |
| `no-trailing-spaces` | warning | yes | yes |
| `final-newline` | warning | yes | yes |
| `no-undefined-references` | error | no | no |
| `require-title` | warning | no | no |
| `no-duplicate-headings` | warning | no | no |
| `no-bare-urls` | warning | no | yes |
| `require-code-block-language` | warning | no | when configured |
| `code-fence-info-spacing` | warning | no | yes |
| `prefer-fenced-code-blocks` | warning | no | yes |

`require-title` reports README files that open with badges, and
`no-duplicate-headings` reports changelogs: both stay out of the preset.
`no-dead-relative-links`, `no-missing-images` and
`no-dead-cross-file-anchors` are in the preset, but report nothing without a
[link context](#check-links-across-files).

Continue with [Fixing](fixing.md) to apply attached safe fixes. Use
[Formatting](formatting.md) for syntax style rather than diagnostics.
