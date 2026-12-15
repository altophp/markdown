# Fixing

`fix()` applies the corrections attached to the problems of enabled lint rules
and keeps every other byte of the document:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(
    "# Guide\n\nVisit https://example.com",
);

$document->fix(
    LintConfig::none()->withRule('no-bare-urls')->withRule('final-newline'),
);

var_export($document->toMarkdown());
echo "\n";
```

```text
'# Guide

Visit <https://example.com>
'
```

The bare URL is now a link, and the source ends with a newline.

## How a fix runs

`fix(LintConfig $config): MarkdownDocument` lints the document with the
config, collects the fix of each problem that has one, and applies them all
in one pass. It changes the document in place and returns the same object.

- `toMarkdown()` returns the fixed source.
- `hasChanges()` is true once a fix changed a byte.
- A problem without a fix stays in the source for you to resolve.

A rule fixes a problem only when the right change is certain: the rendered
output stays the same, or is repaired as the rule intends. When the change
needs a decision, the rule reports the problem with `fix` set to `null`. For
example, `require-code-block-language` has no language to write until you set
its `default-language` option:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("```\necho 'Hello';\n```\n");
$config = LintConfig::none()->withRule('require-code-block-language');

foreach ($document->lint($config) as $problem) {
    var_dump($problem->fix);
}

var_dump($document->fix($config)->hasChanges());
```

```text
NULL
bool(false)
```

The [rule reference](rules.md) marks each rule that can fix, and its page
shows the fix at work.

## Preview the changes

`diff(): Diff` compares the current source with the parsed one.
`toUnifiedString()` writes it in unified diff format:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("# Guide\n\nVisit https://example.com\n");
$document->fix(LintConfig::none()->withRule('no-bare-urls'));

echo $document->diff()->toUnifiedString();
```

```diff
--- original
+++ edited
@@ -1,3 +1,3 @@
 # Guide
 
-Visit https://example.com
+Visit <https://example.com>
```

[Save files](../editing/save.md) covers writing the result and its conflicts.

## Lint again after a fix

`lint()` reads the source the document was parsed from, so after `fix()` the
same object still reports the problems it had before. This is a known bug.
Until it is fixed, parse `toMarkdown()` again to lint the fixed source:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$config = LintConfig::none()->withRule('no-bare-urls');
$document = Markdown::github()->fromString("Visit https://example.com\n");
$document->fix($config);

echo count($document->lint($config))."\n";
echo count(Markdown::github()->fromString($document->toMarkdown())->lint($config))."\n";
```

```text
1
0
```

Parse again the same way when one fix can reveal another problem: `fix()`
runs one lint pass, and the next pass needs the new source.

## Limits and failures

- Two fixes whose ranges overlap throw `PatchConflictException`, from
  `Alto\Markdown\Exception`, and the document keeps its source. Built-in rules
  avoid overlaps with each other; the case comes from
  [custom rules](linting/custom-rules.md).
- Cross-file rules carry no fix, so their problems stay for you to resolve.

Next, [Formatting](formatting.md) normalizes the style of the whole source,
beyond what the rules report.
