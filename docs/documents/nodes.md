# Nodes

Queries return typed handles: a `Heading`, a `Link`, a `CodeBlock`. A handle
reads the values of one node and changes it in place. Alto turns each change
into a patch on the original source, so the rest of the file keeps its bytes.

Every handle shares four methods: `id()`, `kind()`, `range()` for its source
offsets, and `exists()`. A handle belongs to one generation of its document.
After a structural change, a save, or a reparse, use the handle a method
returned or query the document again.

## Section

A section is a heading and everything up to the next heading of the same or a
higher level. Read it with `title()` and `exists()`, then change it with
`rename()`, `append()`, `prepend()`, `replaceBody()`, or `remove()`:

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

echo $document->toMarkdown();
```

```markdown
# Guide

## Install

Run Composer.

Then clear the cache.

## Usage

Call render().
```

A section that does not exist returns a handle whose `exists()` is `false`.
Check it before you change anything.

## Heading

`level()` and `text()` read a heading, `rename()` replaces its text and keeps
its level:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("# Guide\n\n## Install\n");

$heading = $document->headings(level: 2)->first();
$heading?->rename('Installation');

echo $document->toMarkdown();
```

```markdown
# Guide

## Installation
```

## Link

`text()`, `destination()`, and `titleAttribute()` read a link.
`setDestination()` and `setTitleAttribute()` change it:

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

## Image

`altText()`, `destination()`, and `titleAttribute()` read an image.
`setAltText()` and `setDestination()` change it:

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

`language()` returns the info string, or `null` when the fence has none.
`code()` returns the content without the fences. `setLanguage()` and
`replaceCode()` change them:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("```\necho 'hi';\n```\n");

$document->codeBlocks()->first()
    ?->setLanguage('php')
    ->replaceCode("echo 'Hello';\n");

echo $document->toMarkdown();
```

````markdown
```php
echo 'Hello';
```
````

## Front matter

`content()` returns the text between the fences, `fence()` returns `---` or
`+++`, and `decode()` passes the content to a decoder you supply.
`replaceContent()` keeps the fences:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(
    "---\ntitle: Guide\n---\n\n# Guide\n",
);

$document->frontMatter()?->replaceContent("title: User guide\n");

echo $document->toMarkdown();
```

```markdown
---
title: User guide
---

# Guide
```

[Front matter](../language/front-matter.md) covers decoding.

## Block

Every other node is a `Block`: a paragraph, a list, a table, an alert. A block
moves, clones, inserts, replaces, and wraps whole blocks at the top level of
the document:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(
    "# Guide\n\nFirst paragraph.\n\nSecond paragraph.\n",
);

$document->query()->kind('paragraph')->get()->first()
    ?->insertAfter("Inserted paragraph.\n");

echo $document->toMarkdown();
```

```markdown
# Guide

First paragraph.

Inserted paragraph.

Second paragraph.
```

[Rearrange](../editing/rearrange.md) covers every block operation.
