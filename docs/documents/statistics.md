# Statistics

`stats()` measures the current document in one pass and returns a read-only
`Alto\Markdown\Stats\DocumentStats`.

````php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(<<<'MD'
# Release notes

Version 2 adds `toHtml()` and a [migration guide](https://alto.dev/upgrade).

## Breaking changes

Rename the factory before you upgrade. See [the upgrade notes](upgrade.md).

```php
Markdown::github();
```

## Thanks

![Contributors](contributors.png)

MD);

$stats = $document->stats();

echo $stats->wordCount.' words, '.$stats->readingTimeMinutes." min\n";
echo implode("\n", $stats->outline)."\n";

foreach ($stats->sectionWordCounts as $section) {
    echo $section->title.': '.$section->wordCount."\n";
}

echo json_encode($stats->linksByHost)."\n";
````

```text
24 words, 1 min
# Release notes
## Breaking changes
## Thanks
Release notes: 10
Breaking changes: 12
Thanks: 2
{"alto.dev":1}
```

The numbers describe the document at the moment of the call. Call `stats()`
again after an edit.

## Read the properties

All properties are public and read-only.

### Counts

- `wordCount`, `characterCount`: the visible text, counted in words and in
  Unicode characters.
- `readingTimeMinutes`: 0 for a document without words, otherwise
  `wordCount` divided by 200, rounded up, with a minimum of 1.
- `headingCount`, `linkCount`, `imageCount`, `codeBlockCount`, `tableCount`:
  `int`.

### Structure

- `headingsByLevel`: `array<int, int>`, such as `[1 => 1, 2 => 2]`.
- `maxHeadingDepth`: the deepest heading level, as an `int`.
- `outline`: one string per heading, with its `#` markers.
- `sectionWordCounts`: a list of `Alto\Markdown\Stats\SectionWordCount`, with
  `title`, `level`, and `wordCount`, in source order. Sections with the same
  title stay separate.

### Links and code

- `linksByType`: `['internal' => int, 'external' => int]`.
- `linksByHost`: `array<string, int>`, absolute URLs only.
- `codeBlocksByLanguage`: `array<string, int>`, such as `['php' => 1]`.
- `extensionStats`: the [custom metrics](#custom-metrics), keyed
  `extension:metric`.

## Counting rules

- Words are runs of letters, digits, and underscores in visible text:
  headings, paragraphs, link labels, code spans, and image alt text. Code
  blocks, raw HTML, and Markdown punctuation stay outside the count, so
  `toHtml()` counts as one word.
- A link is internal when its destination starts with `#`, and external
  otherwise.
- Links follow the rules of [`links()`](queries.md#links-and-images): autolinks and
  GFM extended autolinks stay outside `linkCount`. Reference links count.
  Table cells contribute to `linkCount` and `imageCount`.

## Custom metrics

An extension adds its own metrics. Implement
`Alto\Markdown\Extension\StatsExtensionInterface`, then yield one
`StatsMetricDefinition` per metric:

```php
use Alto\Markdown\Extension\Stats\StatsBlock;
use Alto\Markdown\Extension\Stats\StatsContext;
use Alto\Markdown\Extension\Stats\StatsMetric;
use Alto\Markdown\Extension\Stats\StatsMetricDefinition;
use Alto\Markdown\Extension\StatsExtensionInterface;
use Alto\Markdown\Markdown;

final readonly class DocsMetrics implements StatsExtensionInterface
{
    public function name(): string
    {
        return 'docs';
    }

    public function statsMetrics(): iterable
    {
        yield new StatsMetricDefinition(
            name: 'alert-count',
            summary: 'Number of GitHub alerts.',
            factory: static fn (): StatsMetric => new AlertCount(),
        );
    }
}

final readonly class AlertCount implements StatsMetric
{
    public function measure(StatsContext $context): int
    {
        $alerts = array_filter(
            $context->blocks(),
            static fn (StatsBlock $block): bool => 'github:alert' === $block->kind,
        );

        return count($alerts);
    }
}

$document = Markdown::github()
    ->with(new DocsMetrics())
    ->fromString(<<<'MD'
# Upgrade

> [!WARNING]
> Back up first.

> [!NOTE]
> Takes a minute.
MD);

var_dump($document->stats()->extensionStats);
```

```text
array(1) {
  ["docs:alert-count"]=>
  int(2)
}
```

- Values are keyed `extension:metric`, so two packages never claim the same
  name.
- A metric name uses lowercase letters, digits, and hyphens.
- `measure()` receives a read-only `StatsContext`: `source()`, `blocks()`,
  and `slice()` for the text of a range. Pass `includeInlines: true` to the
  definition to fill `inlines()` as well.
- `measure()` returns an `int`, `float`, `string`, `bool`, or `null`. An infinite or NaN `float` throws
  `Alto\Markdown\Exception\InvalidStatsResultException`.

Continue with [Editing](../editing.md).
