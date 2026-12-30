# Custom passes

An extension adds its own formatting passes, which run after the twelve built-in
passes and go through the same edit checks.

## Write and register a pass

A pass implements `FormatterPass`: `format(FormatterContext $context): iterable`
yields `FormatterEdit`s. An extension declares its passes through
`FormatterExtensionInterface`. This one writes every thematic break as `---`:

```php
use Alto\Markdown\Extension\Formatter\FormatterContext;
use Alto\Markdown\Extension\Formatter\FormatterEdit;
use Alto\Markdown\Extension\Formatter\FormatterPass;
use Alto\Markdown\Extension\Formatter\FormatterPassDefinition;
use Alto\Markdown\Extension\FormatterExtensionInterface;
use Alto\Markdown\Markdown;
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

$document = Markdown::github()
    ->with(new DocsFormatting())
    ->fromString("# Guide\n\n* * *\n\nText.\n\n___\n");

echo $document->format()->toMarkdown();
```

```markdown
# Guide

---

Text.

---
```

The pass runs under its qualified name, `docs:thematic-break`.

## The context

`FormatterContext` gives a read-only view of the source before the extension
passes run:

- `source(): string`: the whole document source;
- `blocks(): list<FormatterBlock>`: every block with its `kind` (such as
  `paragraph`, `atx-heading`, `list-item`, `fenced-code`, `thematic-break`, or
  `gfm:table`), its `range`, and its nesting `depth`;
- `inlines(): list<FormatterInline>`: inline nodes with their `kind` and
  `range`, filled when the definition sets `includeInlines: true`;
- `slice(SourceRange $range): string`: the source text of a range;
- `style` (`MarkdownStyle`): the style passed to `format()`.

## Edits

`FormatterEdit::replace(SourceRange $range, string $replacement, string $description)`,
`insert(int $offset, string $bytes, string $description)`, and
`delete(SourceRange $range, string $description)` each describe one change.

## The definition

`new FormatterPassDefinition()` takes:

- `name` (`string`): lowercase letters, digits, and hyphens, starting with a
  letter;
- `summary` (`string`): one non-empty sentence;
- `factory` (`callable(): FormatterPass`): creates the pass;
- `order` (`int`, default `0`): extension passes run by ascending `order`,
  then by qualified name;
- `includeInlines` (`bool`, default `false`): fills `inlines()`.

## Validate pass edits

Every exception on this list lives in `Alto\Markdown\Exception`:

- An invalid name or an empty summary throws `InvalidExtensionException` when
  you create the definition.
- Two edits that overlap throw `PatchConflictException` when `format()`
  runs, and the document keeps its source.
- An edit outside the source throws `InvalidFormatterResultException` when
  `format()` runs, and the document keeps its source:

```php
use Alto\Markdown\Exception\InvalidFormatterResultException;
use Alto\Markdown\Extension\Formatter\FormatterContext;
use Alto\Markdown\Extension\Formatter\FormatterEdit;
use Alto\Markdown\Extension\Formatter\FormatterPass;
use Alto\Markdown\Extension\Formatter\FormatterPassDefinition;
use Alto\Markdown\Extension\FormatterExtensionInterface;
use Alto\Markdown\Markdown;
use Alto\Markdown\Source\SourceRange;

final readonly class OutOfRangePass implements FormatterPass
{
    public function format(FormatterContext $context): iterable
    {
        yield FormatterEdit::replace(new SourceRange(0, 100), '', 'Clear the document.');
    }
}

final readonly class BrokenFormatting implements FormatterExtensionInterface
{
    public function name(): string
    {
        return 'broken';
    }

    public function formatterPasses(): iterable
    {
        yield new FormatterPassDefinition('clear', 'Clear the document.', static fn (): FormatterPass => new OutOfRangePass());
    }
}

$document = Markdown::github()->with(new BrokenFormatting())->fromString("# Guide\n");

try {
    $document->format();
} catch (InvalidFormatterResultException $exception) {
    echo $exception->getMessage()."\n";
}

echo $document->toMarkdown();
```

```text
Custom formatter pass "broken:clear" edit range 0..100 must stay within source length 8.
# Guide
```

Next, [Extensions](../../extensions.md) explains how extensions are
registered.
