# Rearrange

Insert, move, clone, replace, and wrap whole top-level blocks through their
`Alto\Markdown\Node\Block` handle.

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Node\Block;

$document = Markdown::github()->fromString(
    "# Guide\n\nInstall *now*.\n\nUsage   notes.\n",
);

[$install, $usage] = $document->query()->kind('paragraph')->get()->all();

if ($install instanceof Block && $usage instanceof Block) {
    $usage->moveBefore($install);
}

echo $document->toMarkdown();
```

```markdown
# Guide

Usage   notes.

Install *now*.
```

A move is a deletion plus an insertion: the moved block keeps its bytes,
spacing and markup included.

## Insert content

`insertBefore()` and `insertAfter()` take a string or a `MarkdownFragment`,
and return a `Collection` of the new blocks:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("# Guide\n\nFirst.\n");

$inserted = $document->title()?->insertAfter("Intro.\n\n> Read this first.\n");

echo count($inserted ?? [])."\n";
echo $document->toMarkdown();
```

```text
2
# Guide

Intro.

> Read this first.

First.
```

Content always lands after the front matter.

## Move a block

`moveBefore(Block $anchor)` and `moveAfter(Block $anchor)` return the moved
handle, which stays current, as the first example shows.

A heading is one block. Moving it leaves the paragraphs under it in place:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(<<<'MD'
# Guide

## Install

Run Composer.

## Usage

Call render.

MD);

[$install, $usage] = $document->headings(level: 2)->all();

$usage->moveBefore($install);

echo $document->toMarkdown();
```

```markdown
# Guide

## Usage

## Install

Run Composer.

Call render.
```

To work on a heading with its body, use the [section methods](../documents/nodes.md#section).

## Clone a block

`cloneBefore(Block $anchor)` and `cloneAfter(Block $anchor)` copy the block
next to the anchor and return the handle of the copy:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Node\Block;

$document = Markdown::github()->fromString("# Guide\n\nRun *Composer*.\n");

$step = $document->query()->kind('paragraph')->get()->first();

if ($step instanceof Block) {
    $step->cloneAfter($step);
}

echo $document->toMarkdown();
```

```markdown
# Guide

Run *Composer*.

Run *Composer*.
```

## Replace a block

`replaceWith()` takes a string or a `MarkdownFragment` and returns a
`Collection` of the replacement blocks. An empty string removes the block:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("# Old title\n\nBody.\n");

$document->title()?->replaceWith("# New title\n\nIntro.\n");

echo $document->toMarkdown();
```

```markdown
# New title

Intro.

Body.
```

## Wrap a block

`wrap(BlockWrapper $wrapper)` puts the block inside a new container and
returns the handle of that container. `Alto\Markdown\Operation\BlockWrapper`
has three constructors:

- `BlockWrapper::quote()` for a block quote;
- `BlockWrapper::bullet(string $marker = '-')` for a bullet item;
- `BlockWrapper::ordered(int $start = 1, string $delimiter = '.')` for an
  ordered item.

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Node\Block;
use Alto\Markdown\Operation\BlockWrapper;

$document = Markdown::github()->fromString("# Guide\n\nInstall *now*.\n");

$paragraph = $document->query()->kind('paragraph')->get()->first();

if ($paragraph instanceof Block) {
    $paragraph->wrap(BlockWrapper::ordered(start: 3, delimiter: ')'));
}

echo $document->toMarkdown();
```

```markdown
# Guide

3) Install *now*.
```

## Combine operations

Operations chain on neighboring blocks. Each block you did not touch keeps its
bytes, spacing and escapes included:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Node\Block;

$document = Markdown::github()->fromString(
    "# Guide\n\nUsage instructions.\n\nRun _Composer_.\n\nDone.\n",
);

[$usage, $run, $done] = $document->query()->kind('paragraph')->get()->all();

if ($usage instanceof Block && $run instanceof Block && $done instanceof Block) {
    $run->moveAfter($done);
    $done->cloneAfter($done);
}

echo $document->toMarkdown();
```

```markdown
# Guide

Usage instructions.

Done.

Done.

Run _Composer_.
```

## Handles after a change

- `moveBefore()` and `moveAfter()` keep the moved handle current.
- After `replaceWith()` or `wrap()`, the original handle is stale: its
  `exists()` returns `false`. Use the returned handles.

## Limits

Every refusal below throws `Alto\Markdown\Exception\InvalidMarkdownArgumentException`:

- A nested block, such as a paragraph inside a list item or a block quote.
  Queries read it, and these operations accept top-level blocks only: direct
  children of the document.
- An anchor from another document.
- The front matter block. Use `replaceContent()` from
  [Front matter](../language/front-matter.md).
- An insertion that would create front matter at the start of the document.

Each operation works on one block, and a section spans several blocks: to
change a heading together with its body, use the
[section methods](../documents/nodes.md#section).

Continue with [Save files](save.md).
