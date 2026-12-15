# Documents

A document keeps the parsed structure of a Markdown source and its original
bytes. Read it, measure it, change it, and render it from the same object,
without parsing twice.

## Create a document

### From a string

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(
    "# Guide\n\nRead the [docs](https://example.com).\n",
);
```

### From a file

`open()` reads and parses a file, and returns a `MarkdownFile`: a document
that also knows its `path()` and can `save()` or `saveAs()`.

```php
use Alto\Markdown\Markdown;

$file = Markdown::github()->open('docs/guide.md');
```

Parse and file failures are listed in [Errors](errors.md).

## Read a document

Typed accessors answer questions about the structure:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(
    "# Guide\n\nRead the [docs](https://example.com).\n",
);

echo $document->title()?->text()."\n";
echo $document->links()->count();
```

```text
Guide
1
```

- [Queries](documents/queries.md) finds headings, sections, links, and code.
- [Nodes](documents/nodes.md) reads and changes one heading, link, or block.
- [Statistics](documents/statistics.md) counts words, links, and sections.

## Change a document

A change patches the source and leaves every other byte in place:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(
    "# Guide\n\nRead the [docs](https://example.com).\n",
);

$document->title()?->rename('User guide');

echo $document->toMarkdown();
```

```markdown
# User guide

Read the [docs](https://example.com).
```

[Editing](editing.md) covers builders, sections, block moves, and saving.

## Render a document

`toHtml()` renders the current state of the document:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(
    "# Guide\n\nRead the [docs](https://example.com).\n",
);

echo $document->toHtml();
```

```html preview
<h1>Guide</h1>
<p>Read the <a href="https://example.com">docs</a>.</p>
```

When rendering is the only operation, call `toHtml()` on the factory and skip
the document. [Conversion](conversion.md) covers HTML and Markdown output.
