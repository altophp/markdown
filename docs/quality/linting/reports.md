# Reports

A `LintReport` holds problems with byte ranges, sorted by position in the
source. The source of the document turns those ranges into lines and columns,
and `toArray()` turns the whole report into data any tool can read.

## Find source positions

`$report->source` holds the `SourceDocument` that was linted,
and `span(SourceRange $range): SourceSpan` gives the start and end positions
of a range:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$document = Markdown::gfm()->fromString("# Café\n\nVoir https://example.com\n");
$report = $document->lint(LintConfig::none()->withRule('no-bare-urls'));
$source = $report->source ?? throw new \LogicException();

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
followed by a combining accent is two. The line index is built once per
source, and each lookup is a binary search.

### UTF-16 columns

Protocols such as LSP count UTF-16 code units. `lineIndex()->utf16Column(int $offset): int`
gives that column, 1-based, for a byte offset. A character outside the Basic
Multilingual Plane, such as `𝄞`, counts as one code point and two code units:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$document = Markdown::gfm()->fromString("𝄞 See https://example.com\n");
$report = $document->lint(LintConfig::none()->withRule('no-bare-urls'));
$source = $report->source ?? throw new \LogicException();

foreach ($report as $problem) {
    echo $source->span($problem->range)->start->column.' ';
    echo $source->lineIndex()->utf16Column($problem->range->startOffset)."\n";
}
```

```text
7 8
```

## Export JSON

`toArray()` returns a versioned structure for a JSON reporter or an editor
integration. It holds no file path, so add your own:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$report = Markdown::gfm()
    ->fromString("# Guide\n\nSee https://example.com\n")
    ->lint(LintConfig::recommended()->withRule('no-bare-urls'));

echo json_encode(['path' => 'guide.md', ...$report->toArray()], JSON_PRETTY_PRINT)."\n";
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

`version` is `LintReport::FORMAT_VERSION`, currently `1`. It changes only when
a key is removed or changes meaning; new keys keep the version.

### Reports built by hand

`new LintReport(array $problems, ?SourceDocument $source = null)` builds a
report from your own `LintProblem` list. Without a source, `toArray()` throws
`InvalidMarkdownOperationException`, from `Alto\Markdown\Exception`, so pass
the source to `toArray(?SourceDocument $source = null)`:

```php
use Alto\Markdown\Lint\LintProblem;
use Alto\Markdown\Lint\LintReport;
use Alto\Markdown\Markdown;
use Alto\Markdown\Source\SourceRange;

$document = Markdown::gfm()->fromString("# Guide\n\nTODO: write.\n");
$report = new LintReport([
    new LintProblem('acme:todo', 'Finish this section.', new SourceRange(9, 13)),
]);

$problem = $report->toArray($document->model()->source())['problems'][0];

echo $problem['line'].':'.$problem['column'].' '.$problem['severity']."\n";
```

```text
3:1 error
```

A `LintProblem` without a severity argument is an error.

Next, [Fixing](../fixing.md) applies the fixes that a report carries.
