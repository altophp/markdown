# Custom passes

An extension adds its own formatting passes. They run after the built-in
passes, and their edits go through the same checks: an edit outside the
source, or one that overlaps another edit, is rejected and the document stays
intact.

## Write a pass

A pass reads a `FormatterContext` and yields `FormatterEdit`s. This one
writes every thematic break as `---`:

```php
use Alto\Markdown\Extension\Formatter\FormatterContext;
use Alto\Markdown\Extension\Formatter\FormatterEdit;
use Alto\Markdown\Extension\Formatter\FormatterPass;
use Alto\Markdown\Source\SourceRange;

final readonly class ThematicBreakPass implements FormatterPass
{
    public function format(FormatterContext $context): iterable
    {
        foreach ($context->blocks() as $block) {
            if ('thematic-break' !== $block->kind) {
                continue;
            }

            $line = rtrim($context->slice($block->range), "\r\n");

            if ('---' !== $line) {
                yield FormatterEdit::replace(
                    new SourceRange($block->range->startOffset, $block->range->startOffset + strlen($line)),
                    '---',
                    'Write the thematic break as three hyphens.',
                );
            }
        }
    }
}
```

### The context

- `source()`: the whole document source;
- `blocks()`: every block with its `kind`, `range`, and nesting `depth`;
- `inlines()`: inline nodes, when the definition sets `includeInlines: true`;
- `slice()`: the source text of a range;
- `style`: the `MarkdownStyle` passed to `format()`.

### Edits

`FormatterEdit::replace()`, `insert()`, and `delete()` each take a
description of the change.

## Register the pass

An extension declares its passes with `FormatterExtensionInterface`:

```php
use Alto\Markdown\Extension\Formatter\FormatterPass;
use Alto\Markdown\Extension\Formatter\FormatterPassDefinition;
use Alto\Markdown\Extension\FormatterExtensionInterface;

final readonly class DocsFormatting implements FormatterExtensionInterface
{
    public function name(): string
    {
        return 'docs';
    }

    public function formatterPasses(): iterable
    {
        yield new FormatterPassDefinition(
            name: 'thematic-break',
            summary: 'Write every thematic break as three hyphens.',
            factory: static fn (): FormatterPass => new ThematicBreakPass(),
        );
    }
}
```

A pass name uses lowercase letters, digits, and hyphens. Extension passes
run by `order`, then by name.

## Format with the extension

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\MarkdownStyle;

$document = Markdown::github()
    ->with(new DocsFormatting())
    ->fromString("# Guide\n\n* * *\n\nText.\n\n___\n");

$document->format(new MarkdownStyle());

echo $document->toMarkdown();
```

```markdown
# Guide

---

Text.

---
```

[Extensions](../../extensions.md) explains how extensions are registered.
