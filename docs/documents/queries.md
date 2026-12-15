# Queries

A document answers questions about its own structure. Each typed accessor
returns handles in source order: one handle, `null`, or a collection.
Collections are lazy and repeatable:

- `first()` stops at the first match and returns `null` when there is none;
- `count()` counts matches without building an array;
- `all()` returns every handle as a list;
- `filter()` returns a narrower lazy collection.

The examples on this page read this changelog:

````php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(<<<'MD'
# Changelog

## 1.1.0

### Added

- Tables in the [GFM profile](https://alto.dev/gfm)

## 1.0.0

### Added

- First release, see [notes](notes.md)

```php
echo 'Hello';
```

```bash
composer require alto/markdown
```
MD);
````

## Title

`title()` returns the first level 1 heading, or `null`:

```php
echo $document->title()?->text();
```

```text
Changelog
```

## Headings

`headings()` returns every heading. Pass a level to keep one level:

```php
foreach ($document->headings(level: 2) as $heading) {
    echo $heading->text()."\n";
}

echo $document->headings()->count();
```

```text
1.1.0
1.0.0
5
```

## Sections

`section()` returns the first section with that title, compared without case.
`sections()` returns all of them, for titles that repeat:

```php
var_dump($document->section('1.0.0')->exists());
var_dump($document->section('Missing')->exists());

echo $document->sections('added')->count();
```

```text
bool(true)
bool(false)
2
```

## Links and images

`links()` and `images()` return inline nodes from paragraphs, headings,
lists, quotes, and alerts:

```php
use Alto\Markdown\Node\Link;

foreach ($document->links() as $link) {
    echo $link->text().' -> '.$link->destination()."\n";
}

$external = $document->links()->filter(
    static fn (Link $link): bool => str_starts_with($link->destination(), 'https://'),
);

echo $external->count();
```

```text
GFM profile -> https://alto.dev/gfm
notes -> notes.md
1
```

## Code blocks

`codeBlocks()` returns fenced and indented code. Pass a language to keep the
blocks with that info string:

```php
echo $document->codeBlocks()->count()."\n";
echo $document->codeBlocks('bash')->first()?->code();
```

```text
2
composer require alto/markdown
```

## Front matter

`frontMatter()` returns the leading metadata block, or `null` when the
document has none or the profile does not read it:

```php
var_dump($document->frontMatter());
```

```text
NULL
```

## Blocks by kind

`query()` selects blocks by kind, including blocks nested in lists and
quotes. `kind()` filters are combined with OR, `where()` predicates with AND:

```php
use Alto\Markdown\Node\NodeHandle;

$code = $document->query()->kind('fenced-code')->get();

$late = $document->query()
    ->kind('atx-heading')
    ->where(static fn (NodeHandle $node): bool => $node->range()->startOffset > 20)
    ->get();

echo $code->count()."\n";
echo $late->count();
```

```text
2
3
```

Core kinds include `paragraph`, `atx-heading`, `setext-heading`,
`fenced-code`, `indented-code`, `html-block`, `block-quote`, `list`,
`list-item`, `thematic-break`, and `link-reference-definition`. Extensions
qualify their kinds: `gfm:table`, `github:alert`, `frontmatter:block`. An
unknown kind returns an empty collection.

[Nodes](nodes.md) lists what each handle reads and changes.
