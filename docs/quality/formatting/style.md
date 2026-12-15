# Style

A `MarkdownStyle` holds every formatting choice. Pass only the options you
change; the others keep their defaults.

```php
use Alto\Markdown\Render\MarkdownStyle;

$style = new MarkdownStyle(
    bulletMarker: '*',
    tableStyle: MarkdownStyle::TABLE_ALIGNED,
);
```

## Markers

### Bullet marker

`bulletMarker`: `-` by default, `*`, or `+`.

### Ordered list delimiter

`orderedListDelimiter`: `.` by default, or `)`.

### Fence marker

`fenceMarker`: `` ` `` by default, or `~`.

Any other value throws `InvalidMarkdownArgumentException`.

## Tables

### Compact tables

`MarkdownStyle::TABLE_COMPACT`, the default `tableStyle`, rewrites only the
delimiter row of each top-level table:

```markdown
| Name | Score |
| :--- | ---: |
| Élodie | 7 |
```

### Aligned tables

`MarkdownStyle::TABLE_ALIGNED` gives every row outer pipes and pads each cell
to the width of its column, following the column alignment:

```markdown
| Name   | Score |
| :----- | ----: |
| Élodie |     7 |
```

East Asian wide characters count as two columns and combining marks as none,
without mbstring. A table with a row longer than its header stays as written.

## Switches

Each spacing pass has a boolean option, `true` by default. Set one to `false`
to keep that part of the source as written:

| Option | Pass |
| --- | --- |
| `removeTrailingSpaces` | [no-trailing-spaces](passes.md#no-trailing-spaces) |
| `normalizeHeadingSpacing` | [atx-heading-spacing](passes.md#atx-heading-spacing) |
| `normalizeFenceInfoSpacing` | [fence-info-spacing](passes.md#fence-info-spacing) |
| `normalizeReferenceDefinitionSpacing` | [reference-definition-spacing](passes.md#reference-definition-spacing) |
| `normalizeBlankLines` | [blank-lines](passes.md#blank-lines) |
| `normalizeTableDelimiters` | [table-delimiter](passes.md#table-delimiter) |
| `finalNewline` | [final-newline](passes.md#final-newline) |

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\MarkdownStyle;

$document = Markdown::github()->fromString("Intro.\n\n\n\nNext.\n");

$document->format(new MarkdownStyle(normalizeBlankLines: false));

echo $document->toMarkdown();
```

```markdown
Intro.



Next.
```
