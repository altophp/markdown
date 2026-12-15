# Heading levels

`HeadingLevelExtension` renders headings at other levels than the source
writes, so a fragment fits inside the outline of the page that shows it:

```php
use Alto\Markdown\Extension\HeadingLevel\HeadingLevelExtension;
use Alto\Markdown\Extension\HeadingLevel\HeadingLevelPolicy;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(
    new HeadingLevelExtension(HeadingLevelPolicy::shift(1)),
);

echo $markdown->toHtml("# Title\n\n## Details\n");
```

```html
<h2>Title</h2>
<h3>Details</h3>
```

The change applies to ATX and Setext headings, nested ones included. The
document, its `toMarkdown()` output, and its diff keep the source levels.

## Choose a policy

`new HeadingLevelExtension(HeadingLevelPolicy $policy)` takes one of three
policies:

- `HeadingLevelPolicy::shift(int $offset)`: adds the offset, from `-5` to `5`,
  to every level.
- `HeadingLevelPolicy::map(array $levels)`: changes only the listed levels,
  such as `[1 => 2, 2 => 4]`.
- `HeadingLevelPolicy::using(callable $callback)`: calls
  `fn (int $level): ?int` for each heading; `null` keeps the level.

```php
use Alto\Markdown\Extension\HeadingLevel\HeadingLevelExtension;
use Alto\Markdown\Extension\HeadingLevel\HeadingLevelPolicy;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new HeadingLevelExtension(
    HeadingLevelPolicy::map([1 => 2, 2 => 4]),
));

echo $markdown->toHtml("# Title\n\n## Details\n\n### Notes\n");
```

```html
<h2>Title</h2>
<h4>Details</h4>
<h3>Notes</h3>
```

## With other features

Other render-time extensions see the new level: [Heading
permalinks](heading-permalinks.md) filter on it, and the [Table of
contents](table-of-contents.md) builds its outline from it.

## Limits and failures

`InvalidExtensionException`, from `Alto\Markdown\Exception`, is thrown:

- when you create a policy with a shift outside `-5` to `5`, or a map value
  outside 1 to 6;
- when a heading would render outside levels 1 to 6, such as a `##` heading
  under `shift(5)`. Rendering fails there, at `toHtml()`.

## Security

The extension changes only the number of existing heading elements, and
reads only the document.

Next, [Heading permalinks](heading-permalinks.md) add stable anchors to
headings.
