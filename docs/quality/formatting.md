# Formatting

Formatting rewrites Markdown syntax into one consistent style. Prose keeps its
line breaks, and code, raw HTML, inline code, and front matter keep their
bytes.

## Format a document

`format()` runs every formatting pass with a `MarkdownStyle`. Each option has
a default, so `new MarkdownStyle()` is already a complete style:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\MarkdownStyle;

$document = Markdown::github()->fromString("* One\n* Two");

$document->format(new MarkdownStyle());

echo $document->toMarkdown();
```

```markdown
- One
- Two
```

Read `diff()` before saving a formatted file. [Save files](../editing/save.md)
covers conflicts.

## Safe changes

A pass changes the source only when the document keeps its meaning. It skips
list boundaries that could merge, nested table delimiters without a safe
source prefix, and multiline reference definitions.

Formatting is idempotent: a second pass over the result changes nothing.

## Go further

- [Style](formatting/style.md): choose markers, table layout, and passes.
- [Passes](formatting/passes.md): what each pass changes.
- [Custom passes](formatting/custom-passes.md): add a pass from an extension.

[Markdown](../conversion/markdown.md) renders normalized Markdown while
leaving the document untouched.
