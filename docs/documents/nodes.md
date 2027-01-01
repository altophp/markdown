# Nodes

Queries return typed handles: a `Section`, a `Heading`, a `Link`, a
`CodeBlock`. A handle reads one node and changes it in place, and Alto turns
each change into a patch on the original source.

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(
    "Read the [guide](http://example.com/guide) first.\n",
);

$document->links()->first()?->setDestination('https://example.com/guide');

echo $document->toMarkdown();
```

```markdown
Read the [guide](https://example.com/guide) first.
```

## Handle lifetimes

Every handle implements `Alto\Markdown\Node\NodeHandle`: `id()`, `kind()`,
`range()` for its source offsets, and `exists()`. A handle belongs to one
state of its document:

- A method that changes a node returns the handle to use next.
- A change to a link or an image makes the other stored link and image
  handles of the same block stale, along with the handle you called.
- A structural change, such as a section append or a block insert, makes
  stored link and image handles stale everywhere.
- `fix()` and `format()` make every stored handle stale when they change
  the source. A pass that leaves the bytes unchanged preserves handles.
- `save()` makes every stored handle stale.

A stale handle answers `exists()` with `false`, and any other call throws
`Alto\Markdown\Exception\StaleHandleException`. Iterate the lazy collection
with `foreach` and change each handle as you reach it:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(
    "See [a](http://a.example) and [b](http://b.example).\n",
);

foreach ($document->links() as $link) {
    $link->setDestination(str_replace('http://', 'https://', $link->destination()));
}

echo $document->toMarkdown();
```

```markdown
See [a](https://a.example) and [b](https://b.example).
```

## Section

A section is a heading and everything up to the next heading of the same or a
higher level. `section()` returns an `Alto\Markdown\Node\Section`:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(<<<'MD'
# Guide

## Install

Run Composer.

## Usage

Call render().

MD);

$document->section('Install')->append("Then clear the cache.\n");
$document->section('Usage')->append("Read the output.\n");

echo $document->toMarkdown();
```

```markdown
# Guide

## Install

Run Composer.

Then clear the cache.

## Usage

Call render().

Read the output.
```

On the last section, `append()`, `replaceBody()`, and `remove()` leave the
document with exactly one final newline.

- `title(): string` and `exists(): bool` read the section.
- `rename(string $title)`, `append()`, and `prepend()` take a string or a
  `MarkdownFragment` and return the `Section`.
- `replaceBody()` and `remove()` return the document.

On a missing section, `exists()` returns `false` and the methods split in two:

- `rename()`, `append()`, and `prepend()` throw
  `Alto\Markdown\Exception\MissingSectionException`.
- `replaceBody()` and `remove()` keep the document as it is and return it.

Check `exists()` first, or create the section with
[`ensure()`](../editing/builder.md#ensure-sections).

## Heading

`level(): int` and `text(): string` read a heading. `rename(string $text)`
replaces its text, keeps its level and style, and returns the `Heading`:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("# Guide\n\n## Install\n");

$document->headings(level: 2)->first()?->rename('Installation');

echo $document->toMarkdown();
```

```markdown
# Guide

## Installation
```

`rename()` writes its argument as inline Markdown: `*` and `` ` `` keep their
meaning. A heading is also a [block](#block).

## Link

- `text(): string`, `destination(): string`, and `titleAttribute(): ?string`
  read a link.
- `setDestination(string $destination)` and
  `setTitleAttribute(?string $title)` change it and return the new `Link`
  handle.

In a GFM table you can edit links and images in the header or body with the
same methods. Changing a destination preserves the surrounding cell padding
and delimiters. A table is one block, so query the table again before using
another stored handle from it.

Changing one use of a reference link rewrites that use as an inline link, and
the shared definition keeps serving the other uses:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(<<<'MD'
See the [guide][docs] and the [manual][docs].

[docs]: http://example.com

MD);

$document->links()->first()?->setDestination('https://example.com/guide');

echo $document->toMarkdown();
```

```markdown
See the [guide](https://example.com/guide) and the [manual][docs].

[docs]: http://example.com
```

## Image

- `altText(): string`, `destination(): string`, and
  `titleAttribute(): ?string` read an image.
- `setAltText(string $altText)` and `setDestination(string $destination)`
  change it and return the new `Image` handle.

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("![Logo](logo.png)\n");

$document->images()->first()
    ?->setAltText('ALTO logo')
    ->setDestination('/img/logo.svg');

echo $document->toMarkdown();
```

```markdown
![ALTO logo](/img/logo.svg)
```

## Code block

- `language(): ?string` returns the info string language, or `null` when the
  fence has none.
- `code(): string` returns the content between the fences.
- `setLanguage(string $language)` and `replaceCode(string $code)` change them
  and return the `CodeBlock`.

````php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("```\necho 'hi';\n```\n");

$document->codeBlocks()->first()
    ?->setLanguage('php')
    ->replaceCode("echo 'Hello';\n");

echo $document->toMarkdown();
````

````markdown
```php
echo 'Hello';
```
````

A language change keeps the fence, the rest of the info string, the code, and
its line endings. `replaceCode()` writes a fence one backtick longer than the
longest backtick run in the new code, and at least three, and it repeats the
block quote or list item prefix on every line, with the dominant line ending
of the document, so the saved file parses back to the same block:

`````php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("> ```\n> old\n> ```\n");

$document->codeBlocks()->first()?->replaceCode("Close with:\n```\n");

echo $document->toMarkdown();
`````

`````markdown
> ````
> Close with:
> ```
> ````
`````

`setLanguage()` throws
`Alto\Markdown\Exception\InvalidMarkdownArgumentException` on indented code,
which has no info string, and on a language that contains whitespace or
backticks.

## Front matter

`frontMatter()` returns a `FrontMatter` handle with `content()`, `fence()`,
`text()`, `decode()`, and `replaceContent()`.
[Front matter](../language/front-matter.md) covers each method.

## Block

Headings, code blocks, paragraphs, lists, tables, and alerts all implement
`Alto\Markdown\Node\Block`. A block inserts content around itself, and moves,
clones, replaces, and wraps whole top-level blocks:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Node\Block;

$document = Markdown::github()->fromString(
    "# Guide\n\nFirst paragraph.\n\nSecond paragraph.\n",
);

$paragraph = $document->query()->kind('paragraph')->get()->first();

if ($paragraph instanceof Block) {
    $paragraph->insertAfter("Inserted paragraph.\n");
}

echo $document->toMarkdown();
```

```markdown
# Guide

First paragraph.

Inserted paragraph.

Second paragraph.
```

Continue with [Statistics](statistics.md), or with
[Rearrange](../editing/rearrange.md) for every block operation.
