# Custom extensions

A custom extension is a class of your application that implements one or more
extension contracts, registered on a factory with `with()`.

```php
use Alto\Markdown\Extension\Html\HtmlDecoratorDefinition;
use Alto\Markdown\Extension\Html\HtmlNodeDecorator;
use Alto\Markdown\Extension\Html\HtmlNodeOutputContext;
use Alto\Markdown\Extension\HtmlDecoratorExtensionInterface;
use Alto\Markdown\Markdown;

final readonly class LazyImage implements HtmlNodeDecorator
{
    public function decorate(HtmlNodeOutputContext $context, string $html): string
    {
        return preg_replace('/^<img\b/', '<img loading="lazy"', $html, 1) ?? $html;
    }
}

final readonly class LazyImages implements HtmlDecoratorExtensionInterface
{
    public function name(): string
    {
        return 'lazy-images';
    }

    public function htmlDecorators(): iterable
    {
        yield HtmlDecoratorDefinition::node('image', new LazyImage());
    }
}

echo Markdown::github()->with(new LazyImages())->toHtml("![Logo](logo.png \"Alto\")\n");
```

```html
<p><img loading="lazy" src="logo.png" alt="Logo" title="Alto" /></p>
```

## The shape of an extension

- `name(): string` returns the extension name. Use lowercase letters, digits,
  and hyphens: Alto prefixes every definition with it, as in
  `lazy-images:...` or `acme:product-name`, so two packages never claim the
  same id.
- Each contract adds one method that yields definitions, such as
  `htmlDecorators()` above. [Extension points](extension-points.md) lists
  them all.
- `with()` compiles the definitions once and returns a new factory, so a
  definition error surfaces before any document is parsed.

## Decorate HTML

An `HtmlNodeDecorator` receives the HTML of one node and returns it changed.
`HtmlDecoratorDefinition` chooses the nodes:

- `node(string $kind, HtmlNodeDecorator $decorator, int $priority = 0)`: one
  native kind, such as `image`, `link`, `paragraph`, or `fenced-code`;
- `linkLike(...)`: links, autolinks, and link-like extension nodes;
- `heading(...)`: ATX and Setext headings;
- `block(...)`: every block.

`HtmlNodeOutputContext` gives the node `kind`, its `source()`, and its
attributes through `attribute()`, `string()`, `int()`, and `bool()`: a link
or an image has a `destination` and a `title`, an image an `alt`, and a
heading a `level`. Escape every value you insert with `escapeText()`,
`escapeAttribute()`, or `escapeUrl()`:

```php
use Alto\Markdown\Extension\Html\HtmlDecoratorDefinition;
use Alto\Markdown\Extension\Html\HtmlNodeDecorator;
use Alto\Markdown\Extension\Html\HtmlNodeOutputContext;
use Alto\Markdown\Extension\HtmlDecoratorExtensionInterface;
use Alto\Markdown\Markdown;

final readonly class DownloadLink implements HtmlNodeDecorator
{
    public function decorate(HtmlNodeOutputContext $context, string $html): string
    {
        if (!str_ends_with($context->string('destination'), '.pdf')) {
            return $html;
        }

        $name = basename($context->string('destination'));

        return preg_replace('/^<a\b/', '<a download="'.$context->escapeAttribute($name).'"', $html, 1) ?? $html;
    }
}

final readonly class Downloads implements HtmlDecoratorExtensionInterface
{
    public function name(): string
    {
        return 'downloads';
    }

    public function htmlDecorators(): iterable
    {
        yield HtmlDecoratorDefinition::linkLike(new DownloadLink());
    }
}

echo Markdown::github()
    ->with(new Downloads())
    ->toHtml("Read the [guide](files/guide.pdf) or the [site](https://altophp.com).\n");
```

```html
<p>Read the <a download="guide.pdf" href="files/guide.pdf">guide</a> or the <a href="https://altophp.com">site</a>.</p>
```

Decorators of one node run by ascending `priority`. The active HTML policy
still filters the final HTML.

## Add inline syntax

An inline definition pairs a parser with two outputs: an
`HtmlInlineRenderer` for HTML and a `MarkdownInlinePrinter` for Markdown
output. This extension turns `{{Ctrl+C}}` into `<kbd>Ctrl+C</kbd>`:

```php
use Alto\Markdown\Extension\Inline\HtmlInlineOutputContext;
use Alto\Markdown\Extension\Inline\HtmlInlineRenderer;
use Alto\Markdown\Extension\Inline\InlineDefinition;
use Alto\Markdown\Extension\Inline\InlineNode;
use Alto\Markdown\Extension\Inline\InlineParseContext;
use Alto\Markdown\Extension\Inline\InlineParser;
use Alto\Markdown\Extension\Inline\InlineParseResult;
use Alto\Markdown\Extension\Inline\MarkdownInlineOutputContext;
use Alto\Markdown\Extension\Inline\MarkdownInlinePrinter;
use Alto\Markdown\Extension\InlineExtensionInterface;
use Alto\Markdown\Markdown;

final readonly class KeyParser implements InlineParser
{
    public function triggerByte(): string
    {
        return '{';
    }

    public function tryParse(InlineParseContext $context): ?InlineParseResult
    {
        $remaining = $context->remaining();

        if (!str_starts_with($remaining, '{{')) {
            return null;
        }

        $close = strpos($remaining, '}}', 2);

        if (false === $close || 2 === $close) {
            return null;
        }

        return new InlineParseResult(
            $context->offset() + $close + 2,
            new InlineNode(substr($remaining, 2, $close - 2)),
        );
    }
}

final readonly class KeyOutput implements HtmlInlineRenderer, MarkdownInlinePrinter
{
    public function render(HtmlInlineOutputContext $context): string
    {
        return '<kbd>'.$context->escapeText($context->node->text).'</kbd>';
    }

    public function print(MarkdownInlineOutputContext $context): string
    {
        return '{{'.$context->node->text.'}}';
    }
}

final readonly class KeyExtension implements InlineExtensionInterface
{
    public function name(): string
    {
        return 'keys';
    }

    public function inlines(): iterable
    {
        $output = new KeyOutput();

        yield new InlineDefinition(kind: 'key', parser: new KeyParser(), html: $output, markdown: $output);
    }
}

echo Markdown::github()
    ->with(new KeyExtension())
    ->toHtml("Press {{Ctrl+C}} to copy, then {{<Esc>}}. Code keeps `{{x}}`.\n");
```

```html
<p>Press <kbd>Ctrl+C</kbd> to copy, then <kbd>&lt;Esc&gt;</kbd>. Code keeps <code>{{x}}</code>.</p>
```

- `triggerByte()` returns the one byte that wakes the parser up. The parser
  never runs inside code spans or on an escaped trigger.
- `tryParse()` reads from `$context->offset()` and returns an
  `InlineParseResult` with the end offset and an `InlineNode`, or `null` to
  leave the bytes to the other parsers.
- `new InlineNode(string $text, array $attributes = [])` holds the text and
  scalar attributes, read back with `attribute()`, `string()`, and `int()`.
- `new InlineDefinition(string $kind, InlineParser $parser, HtmlInlineRenderer $html, MarkdownInlinePrinter $markdown, ?InlineLinkSemantics $link = null)`:
  the kind becomes `keys:key`. Pass `InlineLinkSemantics` when the node is a
  link, so link decorators and link rewriting see it.

## Add a metric

A `StatsExtensionInterface` adds a value to `$document->stats()`, stored under
`extension:metric`:

```php
use Alto\Markdown\Extension\Stats\StatsContext;
use Alto\Markdown\Extension\Stats\StatsMetric;
use Alto\Markdown\Extension\Stats\StatsMetricDefinition;
use Alto\Markdown\Extension\StatsExtensionInterface;
use Alto\Markdown\Markdown;

final readonly class BlockCount implements StatsMetric
{
    public function measure(StatsContext $context): int
    {
        return count($context->blocks());
    }
}

final readonly class AcmeMetrics implements StatsExtensionInterface
{
    public function name(): string
    {
        return 'acme';
    }

    public function statsMetrics(): iterable
    {
        yield new StatsMetricDefinition(
            name: 'block-count',
            summary: 'Number of parsed blocks.',
            factory: static fn (): StatsMetric => new BlockCount(),
        );
    }
}

$stats = Markdown::github()->with(new AcmeMetrics())->fromString("# Guide\n\nBody.\n")->stats();

var_dump($stats->extensionStats);
```

```text
array(1) {
  ["acme:block-count"]=>
  int(3)
}
```

[Statistics](../documents/statistics.md#custom-metrics) covers the context and
the values a metric may return.

## Other contracts

- Lint rules: [Custom rules](../quality/linting/custom-rules.md).
- Formatting passes: [Custom passes](../quality/formatting/custom-passes.md).
- Link destinations: [Link rewriting](rendering/link-rewriting.md) accepts
  your own callback.
- Block syntax and document transforms: see their interfaces in
  [Extension points](extension-points.md).

## Register extensions

Every exception on this list lives in `Alto\Markdown\Exception`, and `with()`
throws it before any document is parsed:

- Two extensions with the same name throw `DuplicateExtensionException`.
- A trigger byte that the profile reserves, such as `*`, throws
  `InvalidExtensionException`, and so do an invalid kind or definition name
  and a decorator that targets an unknown node kind.
- `with()` accepts any extension name today, including one with spaces; keep
  to lowercase letters, digits, and hyphens so ids stay readable.

Build the factory at application startup to check configuration early.
When testing a custom extension, check its return values as well.
Parser results must satisfy the block and inline contracts
(`InvalidBlockResultException` and `InvalidInlineResultException`).
Declare node kinds before using them (`UnknownNodeKindException`)
and return finite numbers for statistics (`InvalidStatsResultException`).
Check the source ranges returned by rules and passes
(`InvalidLintResultException` and `InvalidFormatterResultException`).

Extensions run as trusted PHP code: escape what you emit, and read files or
the network only through a resolver your application injects.

Next, [Extension points](extension-points.md) lists every contract with its
method.
