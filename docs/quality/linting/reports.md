# Reports

A `LintReport` gives byte ranges. The document source turns them into lines
and columns, and `toArray()` turns the report into data any tool can read.

## Locate problems

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$document = Markdown::gfm()->fromString("# Café\n\nVoir https://example.com\n");
$report = $document->lint(LintConfig::none()->withRule('no-bare-urls'));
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

```text
3:6-3:25 Bare URL should be an explicit link.
```

### Lines and columns

Lines and columns start at 1, and the end position is exclusive. A line ends
at `\n`, `\r\n`, or a lone `\r`.

Columns count Unicode code points. A precomposed `é` is one column, and `e`
followed by a combining accent is two. For protocols that count UTF-16 code
units, such as LSP, use `lineIndex()->utf16Column()`.

The line index is built once per source, and each lookup is a binary search.

## Export JSON

`toArray()` returns a versioned structure for a JSON reporter or an editor
integration. It holds no file path, so add your own:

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
    "summary": {
        "problems": 1,
        "errors": 0,
        "warnings": 1,
        "fixable": 1
    }
}
```

### Format version

`version` is `LintReport::FORMAT_VERSION`. It changes only when a key is
removed or changes meaning; new keys keep the version.

### Reports built by hand

A report built by hand has no source. Pass one to `toArray()` to get lines and
columns.
