# Rearrange

Insert, move, clone, replace, and wrap whole top-level blocks. The rest of the
document keeps its bytes.

## Move and clone

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Node\Block;
use Alto\Markdown\Operation\BlockWrapper;

$document = Markdown::github()->fromString(
    "# Guide\n\nInstall instructions.\n\nUsage instructions.\n",
);

$paragraphs = $document->query()->kind('paragraph')->get()->all();
$install = $paragraphs[0] ?? null;
$usage = $paragraphs[1] ?? null;

if (!$install instanceof Block || !$usage instanceof Block) {
    throw new \LogicException('Expected two top-level paragraphs.');
}

$usage->moveBefore($install);
$copy = $install->cloneAfter($install);
$quoted = $copy->wrap(BlockWrapper::quote());
```

- `moveBefore()` and `moveAfter()` keep the moved handle current and return it.
- `cloneBefore()` and `cloneAfter()` return a new handle of the same block type.
- The destination must belong to the same document.

## Replace and wrap

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Operation\BlockWrapper;

$document = Markdown::github()->fromString("# Old title\n");
$title = $document->title();

if ($title !== null) {
    $replacements = $title->replaceWith("# New title\n\nNew instructions.\n");
}

$quote = BlockWrapper::quote();
$bullet = BlockWrapper::bullet();
$ordered = BlockWrapper::ordered(start: 3, delimiter: ')');
```

- `replaceWith()` takes a string or a `MarkdownFragment` and returns the
  replacement blocks. An empty string removes the block.
- `wrap()` returns the new outer container: a block quote, a bullet item, or an
  ordered item.
- After a replace or a wrap, the original handle is stale: use the returned
  handles.

## Insert

- Insertion takes a string or a `MarkdownFragment`.
- Content always lands after the front matter.

## Top-level blocks only

A top-level block is a direct child of the document: a heading, a paragraph, a
list, a table, a code block, or an HTML block.

- A paragraph inside a list item or a block quote is nested. Queries read it;
  these operations reject it rather than guess list or quote prefixes.
- A heading is one block. Moving or wrapping an `h2` leaves the paragraphs under
  it in place. To change a heading with its body, use the
  [section methods](content.md#sections).
- Not supported yet: moving, cloning, or wrapping a complete section.

## What stays untouched

- The BOM and the source line endings.
- Every byte outside the change: a move is a deletion plus an insertion, so the
  moved block and its neighbours are not re-rendered.
- The order of pending work: when edits overlap, Alto widens to a safe patch
  rather than reordering them.
- The front matter: generic operations reject it; use `replaceContent()`.
- The document shape: Alto checks the future block order first, so a thematic
  break can never turn the next block into front matter.

These operations change structure only. Attributes and metadata on native
blocks stay out of their reach.
