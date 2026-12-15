# Builder

Build Markdown from PHP when your application owns the content, then use it as
a new document or insert it into an existing one.

```php
use Alto\Markdown\Markdown;

echo Markdown::github()
    ->builder()
    ->h1('Release notes')
    ->paragraph('Changes for the next version.')
    ->unorderedList(['Parser updates', 'Formatter fixes'])
    ->toMarkdown();
```

```markdown
# Release notes

Changes for the next version.

- Parser updates
- Formatter fixes
```

Builder text is literal. Alto escapes a character only where it would start
Markdown syntax: `*bold*` becomes `\*bold\*` and shows its stars, and `1. Step`
at the start of a line becomes `1\. Step`. Periods, commas, and other plain
punctuation stay as written. Use a fragment and `raw()` when the text is
Markdown.

## Build a document

`builder()` returns an `Alto\Markdown\Builder\MarkdownBuilder`. Every method
below adds one block and returns the builder:

- `heading(int $level, string $text)`, `h1(string $text)`, `h2(string $text)`
- `paragraph(string $text)`
- `unorderedList(iterable $items)`, `orderedList(iterable $items)`
- `blockquote(string $text)`
- `codeBlock(?string $language, string $code)`
- `thematicBreak()`

Two methods end the chain:

- `toMarkdown(?RenderOptions $options = null): string` returns the Markdown.
- `document(): MarkdownDocument` returns a document to query, edit, or render.

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()
    ->builder()
    ->heading(3, 'Notes')
    ->paragraph('Write *bold* with two stars.')
    ->orderedList(['One', 'Two'])
    ->codeBlock('php', 'echo 1;')
    ->document();

echo $document->toMarkdown();
```

````markdown
### Notes

Write \*bold\* with two stars.

1. One
2. Two

```php
echo 1;
```
````

## Insert fragments

A fragment carries generated content into an existing document. `fragment()`
returns an `Alto\Markdown\Builder\MarkdownFragmentBuilder` with three methods:

- `paragraph(string $text)` adds escaped text.
- `codeBlock(?string $language, string $code)` adds a fenced block.
- `raw(string $markdown)` adds Markdown bytes as they are.

`toFragment()` returns a `MarkdownFragment`. Every method that takes content,
such as `Section::append()` or `Block::insertAfter()`, accepts a string or a
fragment:

````php
use Alto\Markdown\Markdown;

$factory = Markdown::github();

$document = $factory->fromString(<<<'MD'
# Guide

## Install

Run Composer.

## Usage

Call render.

MD);

$fragment = $factory->fragment()
    ->raw("Read the [guide](/guide).\n")
    ->codeBlock('bash', 'composer install')
    ->toFragment();

$document->section('Install')->append($fragment);

echo $document->toMarkdown();
````

````markdown
# Guide

## Install

Run Composer.

Read the [guide](/guide).

```bash
composer install
```

## Usage

Call render.
````

Call `raw()` only for Markdown your application trusts and validates.

## Ensure sections

`ensure()` returns an `Alto\Markdown\Document\EnsureRunner`.
`section(string $title, ?int $level = null)` names a section to create when
it is missing, and `apply()` creates them and returns the document:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("# Guide\n\nIntro text\n");

$document
    ->ensure()
    ->section('Installation', 2)
    ->section('Changelog', 2)
    ->apply();

echo $document->toMarkdown();
```

```markdown
# Guide

Intro text

## Installation

## Changelog
```

- A missing section lands at the end of the document.
- Titles compare without case, so an existing `## installation` counts.
- Without a level, the heading is level 1.
- Running the same `ensure()` again keeps the document as it is.

Continue with [Rearrange](rearrange.md).
