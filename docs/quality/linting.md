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
            "message": "Bare URL should be wrapped in angle brackets.",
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

`require-title` skips front matter and accepts a non-empty `title` key in it
as the document title. Set `RequireTitleOptions::$frontMatterTitle` to another
key, or to `null` to require a heading. The key is found by a line scan of
top-level `key: value` (YAML) or `key = value` (TOML) lines; pass a
`FrontMatterDecoder`, such as alto/frontmatter, to read the decoded mapping
instead.

The built-in set covers title and heading structure, dead anchors and
references, image alternatives, empty and bare links, code fence language and
closure, GFM table columns, trailing spaces, and final newlines.

Continue with [Fixing](fixing.md) to apply attached safe fixes. Use
[Formatting](formatting.md) for syntax style rather than diagnostics.
