# Queries

A document answers questions about its own structure through typed accessors.

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(<<<'MD'
# Changelog

## 1.1.0

## 1.0.0
MD);

foreach ($document->headings(level: 2) as $heading) {
    echo $heading->text()."\n";
}
```

```text
1.1.0
1.0.0
```

Each accessor returns one handle, `null`, or an `Alto\Markdown\Query\Collection`
of handles in source order. A collection is lazy and repeatable:

- `first()` stops at the first match and returns the handle, or `null`.
- `count()` returns an `int`.
- `all()` returns every handle as a list.
- `filter(callable $predicate)` returns a narrower lazy collection.
- `foreach` walks the handles one by one.

Prefer `foreach` over `all()` when you change the handles: an edit makes the
other stored handles of the same block stale. [Nodes](nodes.md) explains
handle lifetimes.

## Title

`title()` returns the first level 1 `Heading`, or `null`:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("Intro.\n\n# Changelog\n\n# Archive\n");

echo $document->title()?->text()."\n";
```

```text
Changelog
```

## Headings

`headings(?int $level = null)` returns a collection of `Heading`, ATX and
setext alike. Pass a level to keep one level:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(<<<'MD'
# Changelog

## 1.1.0

### Added

## 1.0.0
MD);

echo $document->headings()->count()."\n";
echo $document->headings(level: 3)->first()?->text()."\n";
```

```text
4
Added
```

`text()` returns the heading as plain text, with its Markdown markup removed.

## Sections

`section(string $title)` returns the first `Section` with that title.
`sections(string $title)` returns a collection of every section with that
title:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(<<<'MD'
# Changelog

## 1.1.0

### Added

## 1.0.0

### Added
MD);

var_dump($document->section('1.0.0')->exists());
var_dump($document->section('Missing')->exists());
echo $document->sections('added')->count()."\n";
```

```text
bool(true)
bool(false)
2
```

- Titles compare without case, on the plain heading text: the heading
  ``## Install `pkg` `` matches `section('install pkg')`.
- `section()` always returns a `Section`. For a missing title it returns a handle
  whose `exists()` is `false`; [Nodes](nodes.md#section) lists what each
  method does on it.

## Links and images

`links()` returns a collection of `Link`, and `images()` a collection of
`Image`, from paragraphs, headings, list items, block quotes, alerts and table cells:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Node\Link;

$document = Markdown::github()->fromString(<<<'MD'
Read the [guide](https://alto.dev/guide) and the [notes](notes.md).

![Logo](logo.png)
MD);

foreach ($document->links() as $link) {
    echo $link->text().' -> '.$link->destination()."\n";
}

$external = $document->links()->filter(
    static fn (Link $link): bool => str_starts_with($link->destination(), 'https://'),
);

echo $external->count()."\n";
echo $document->images()->first()?->altText()."\n";
```

```text
guide -> https://alto.dev/guide
notes -> notes.md
1
Logo
```

Reference links count, with the destination of their definition. In the GFM
and GitHub profiles the collections include links and images in table headers
and body cells, in source order. The ranges refer to the original document,
including any padding and escaped pipes before a link. You can iterate over
the collections and change destinations as in [Nodes](nodes.md#link).
After inserting a new table as a fragment, parse the updated Markdown
before querying links in that fragment.

Both collections skip autolinks such as `<https://example.com>` and GFM
extended autolinks such as `www.example.com`.

## Code blocks

`codeBlocks(?string $language = null)` returns a collection of `CodeBlock`:
fenced and indented code, including code nested in lists and quotes. Pass a
language to keep the blocks with that info string:

````php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(<<<'MD'
```php
echo 'Hello';
```

```bash
composer require alto/markdown
```
MD);

echo $document->codeBlocks()->count()."\n";
echo $document->codeBlocks('bash')->first()?->code();
````

```text
2
composer require alto/markdown
```

## Front matter

`frontMatter()` returns the leading metadata block, or `null`.
[Front matter](../language/front-matter.md) covers it.

## Blocks by kind

`query()` returns an `Alto\Markdown\Query\MarkdownQuery`. It selects blocks
by kind, including blocks nested in lists and quotes:

- `kind(string $kind)` adds a kind; several kinds combine with OR.
- `where(callable $predicate)` adds a predicate that receives a `NodeHandle`;
  several predicates combine with AND.
- `get()` returns a collection typed `NodeHandle`. Block kinds yield `Block`
  handles: check `instanceof Block` before a
  [block operation](../editing/rearrange.md).

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Node\NodeHandle;

$document = Markdown::github()->fromString(<<<'MD'
# Guide

Intro.

## Install

Run Composer.
MD);

$paragraphs = $document->query()->kind('paragraph')->get();

$late = $document->query()
    ->kind('atx-heading')
    ->where(static fn (NodeHandle $node): bool => $node->range()->startOffset > 0)
    ->get();

echo $paragraphs->count()."\n";
echo $late->count()."\n";
```

```text
2
1
```

Core kinds are `paragraph`, `atx-heading`, `setext-heading`, `fenced-code`,
`indented-code`, `html-block`, `block-quote`, `list`, `list-item`,
`thematic-break`, and `link-reference-definition`. Extensions qualify their
kinds: `gfm:table`, `github:alert`, `frontmatter:block`. An unknown kind
returns an empty collection.

Continue with [Nodes](nodes.md).
