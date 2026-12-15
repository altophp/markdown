# Editing

Each change to a document edits only the bytes it touches, and the rest of the
source stays as the author wrote it.

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(<<<'MD'
# Guide

## Install

Old   instructions.

## Usage

Call *render()*.

MD);

$document->section('Install')->replaceBody("Run Composer.\n");

echo $document->toMarkdown();
```

```markdown
# Guide

## Install

Run Composer.

## Usage

Call *render()*.
```

The model changes at once: queries and `toHtml()` see the new body right
away. `toMarkdown()` and `save()` write the patched source, and
`hasChanges()` and `diff()` report what is pending.

- [Builder](editing/builder.md): create documents and fragments from code.
- [Rearrange](editing/rearrange.md): insert, move, clone, replace, and wrap top-level blocks.
- [Save files](editing/save.md): preview pending changes and write them safely.

[Nodes](documents/nodes.md) lists the change methods of each handle: sections,
headings, links, images, code blocks, and front matter. Continue with
[Builder](editing/builder.md).
