# Documents

A document keeps the parsed structure of a Markdown source together with its
original bytes. You read it, measure it, change it, and render it from the same
object, and the source is parsed once.

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(
    "# Guide\n\nRead the [docs](https://example.com).\n",
);

echo $document->title()?->text()."\n";
echo $document->links()->count()."\n";
echo $document->toHtml();
```

```text
Guide
1
<h1>Guide</h1>
<p>Read the <a href="https://example.com">docs</a>.</p>
```

Every query, edit, and render works on one parsed model, and each edit
updates that model at once. The untouched bytes of the source stay available
for `toMarkdown()` and `save()`.

## Create a document

### From a string

`fromString(string $source, ?ParseOptions $options = null)` returns an
`Alto\Markdown\MarkdownDocument`, as in the first example.
[Validate](security/validate.md) covers the parse limits of `ParseOptions`.

### From a file

`open(string $path, ?ParseOptions $options = null)` reads and parses a file,
and returns an `Alto\Markdown\MarkdownFile`: a document that also has
`path()`, `save()`, and `saveAs()`.

```php
use Alto\Markdown\Markdown;

file_put_contents(__DIR__.'/guide.md', "# Guide\n\nInstall the package.\n");

$file = Markdown::github()->open(__DIR__.'/guide.md');

echo basename($file->path())."\n";
echo $file->title()?->text()."\n";
```

```text
guide.md
Guide
```

A missing or unreadable path throws
`Alto\Markdown\Exception\FileReadException`. Its public `path` property holds
the path you passed.

## Work with a document

- [Queries](documents/queries.md): find headings, sections, links, images, and code.
- [Nodes](documents/nodes.md): read and change one heading, link, or block.
- [Statistics](documents/statistics.md): count words, links, and sections.
- [Editing](editing.md): build content, rearrange blocks, and save files.
- [Conversion](conversion.md): render HTML or Markdown.

When rendering is the only operation, call `toHtml()` on the factory and skip
the document. Continue with [Queries](documents/queries.md).
