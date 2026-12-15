# Editing

Alto edits a source-backed document: each change updates the model at once and
records the smallest safe source change for export or save.

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(
    "# Guide\n\n## Install\n\nOld instructions.\n",
);

$document->section('Install')->replaceBody("Run Composer.\n");
$markdown = $document->toMarkdown();
```

Only the section body changes:

```markdown
# Guide

## Install

Run Composer.
```

- [Builder](editing/builder.md): create documents and fragments from code.
- [Edit content](editing/content.md): change sections, headings, code, links, and front matter.
- [Rearrange](editing/rearrange.md): insert, move, clone, replace, and wrap top-level blocks.
- [Save files](editing/save.md): preview pending changes and write them safely.
