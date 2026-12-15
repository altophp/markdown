# Markdown

`toMarkdown()` writes a document back as Markdown, either as the author's
source with your edits applied or as normalized Markdown in one style.

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\RenderOptions;

$document = Markdown::github()->fromString("Title\n=====\n\n* One\n* Two\n");

echo $document->toMarkdown();
echo "---\n";
echo $document->toMarkdown(new RenderOptions());
```

```markdown
Title
=====

* One
* Two
---
# Title

- One
- Two
```

`MarkdownDocument::toMarkdown(?RenderOptions $options = null): string` picks
its mode from the argument: without options it keeps the source, and with any
`RenderOptions` it normalizes, even when the options only carry an HTML policy.

## Keep the source

Without options, `toMarkdown()` applies the pending edits and keeps every
other byte, the line endings, and a UTF-8 BOM:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("Title\n=====\n\n* One\n* Two\n");
$document->title()?->rename('Guide');

echo $document->toMarkdown();
```

```markdown
Guide
=====

* One
* Two
```

The heading keeps its setext style and the list keeps its `*` markers. To
write the result to disk, use [Save files](../editing/save.md), which adds
conflict checks and atomic replacement.

## Normalize the output

Pass `RenderOptions` to render the model in one consistent style. The `style:`
argument takes an `Alto\Markdown\Render\MarkdownStyle`, and `null` means the
default style:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\MarkdownStyle;
use Alto\Markdown\Render\RenderOptions;

$document = Markdown::github()->fromString("* One\n* Two\n\n~~~js\ncode\n~~~\n");

echo $document->toMarkdown(new RenderOptions(
    style: new MarkdownStyle(bulletMarker: '*', fenceMarker: '~'),
));
```

```markdown
* One
* Two

~~~js
code
~~~
```

Normalized output always uses ATX headings, and it rewrites table delimiter
rows, blank lines, and trailing spaces.

It escapes a character only where it would start Markdown syntax, such as `1.`
at the start of a line or stars around a word. Periods and commas stay as
written:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\MarkdownStyle;
use Alto\Markdown\Render\RenderOptions;

$document = Markdown::github()->fromString("1) Press Ctrl.\n2) Save, then quit.\n\n2026\\. A year, not a list.\n");

echo $document->toMarkdown(new RenderOptions(
    style: new MarkdownStyle(orderedListDelimiter: '.'),
));
```

```markdown
1. Press Ctrl.
2. Save, then quit.

2026\. A year, not a list.
```

A trigger of an inline extension, such as `.` for smart punctuation, is
escaped only where the extension would transform the text.

Two adjacent lists of the same type keep their own markers, as `format()`
does, so they stay two lists. A list with no such neighbor takes the style
marker. Reference definitions print as `[label]: destination "title"`:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\RenderOptions;

$document = Markdown::github()->fromString(
    "* One\n- Two\n\nSee the [guide][].\n\n[Guide]: <my guide.md> 'The guide'\n",
);

echo $document->toMarkdown(new RenderOptions());
```

```markdown
* One

- Two

See the [guide](my%20guide.md "The guide").

[Guide]: <my guide.md> "The guide"
```

### Style options

`MarkdownStyle` takes named arguments. The main ones:

- `bulletMarker: '-'`: `-`, `*`, or `+`.
- `orderedListDelimiter: '.'`: `.` or `)`.
- `` fenceMarker: '`' ``: `` ` `` or `~`.
- `finalNewline: true`, `removeTrailingSpaces: true`,
  `normalizeBlankLines: true`.
- `tableStyle: 'compact'`.

`MarkdownStyle::commonmark()`, `gfm()`, and `github()` return one preset per
profile, and the three presets currently hold the default values.
[Style](../quality/formatting/style.md) lists every option.

## Normalize in place

`format(?MarkdownStyle $style = null)` applies a style to the document as
pending edits, so `save()` writes them and `diff()` shows them.
[Formatting](../quality/formatting.md) covers it.

Continue with [Security](../security.md).
