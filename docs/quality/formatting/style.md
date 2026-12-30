# Formatting style

A `MarkdownStyle`, from `Alto\Markdown\Render`, holds every formatting choice.
Pass only the options you change; the others keep their defaults:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\MarkdownStyle;

$document = Markdown::github()->fromString(<<<'MD'
* One
* Two

| Name | Score |
|:-|-:|
| Élodie | 7 |
MD);

$document->format(new MarkdownStyle(
    bulletMarker: '+',
    tableStyle: MarkdownStyle::TABLE_ALIGNED,
));

echo $document->toMarkdown();
```

```markdown
+ One
+ Two

| Name   | Score |
| :----- | ----: |
| Élodie |     7 |
```

## Markers

The marker passes always run, so they write the marker you choose here:

- `bulletMarker` (`string`, default `'-'`): `'-'`, `'*'`, or `'+'`.
- `orderedListDelimiter` (`string`, default `'.'`): `'.'` or `')'`.
- `fenceMarker` (`string`, default `` '`' ``): `` '`' `` or `'~'`.

## Tables

`tableStyle` (`string`, default `MarkdownStyle::TABLE_COMPACT`) sets the
layout of top-level GFM tables.

### Compact tables

`MarkdownStyle::TABLE_COMPACT` rewrites only the delimiter row of each table:

```markdown
| Name | Score |
| :--- | ---: |
| Élodie | 7 |
```

### Aligned tables

`MarkdownStyle::TABLE_ALIGNED` gives every row outer pipes and pads each cell
to the width of its column, following the column alignment, as the first
example shows.

East Asian wide characters count as two columns and combining marks as zero,
and the result is the same with or without mbstring. A table with a row longer than its header keeps its
source.

## Paragraphs

`wrapWidth` (`int`, default `80`) is the width, in characters, that paragraphs
are rewrapped at. `0` leaves the line breaks as written. Any other value must
be at least `MarkdownStyle::MIN_WRAP_WIDTH` (20), or the constructor throws
`InvalidMarkdownArgumentException`.

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\MarkdownStyle;

$document = Markdown::github()->fromString("One line\nbroken in two\n");

$document->format(new MarkdownStyle(wrapWidth: 60));

echo $document->toMarkdown();
```

```markdown
One line broken in two
```

See [paragraph-wrap](passes.md#paragraph-wrap) for what is kept and what is
joined.

## Switches

Each spacing pass has a boolean option, `true` by default. Set one to `false`
to keep that part of the source as written:

- `removeTrailingSpaces`: [no-trailing-spaces](passes.md#no-trailing-spaces);
- `normalizeHeadingSpacing`: [atx-heading-spacing](passes.md#atx-heading-spacing);
- `normalizeFenceInfoSpacing`: [fence-info-spacing](passes.md#fence-info-spacing);
- `normalizeParagraphIndent`: [paragraph-indent](passes.md#paragraph-indent);
- `normalizeReferenceDefinitionSpacing`: [reference-definition-spacing](passes.md#reference-definition-spacing);
- `normalizeBlankLines`: [blank-lines](passes.md#blank-lines);
- `normalizeTableDelimiters`: [table-delimiter](passes.md#table-delimiter);
- `finalNewline`: [final-newline](passes.md#final-newline).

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

## Validate a style

Any other marker, delimiter, or table style throws
`InvalidMarkdownArgumentException`, from `Alto\Markdown\Exception`, when you
create the style:

```php
use Alto\Markdown\Exception\InvalidMarkdownArgumentException;
use Alto\Markdown\Render\MarkdownStyle;

try {
    new MarkdownStyle(bulletMarker: '>');
} catch (InvalidMarkdownArgumentException $exception) {
    echo $exception->getMessage()."\n";
}
```

```text
Invalid bullet marker ">" (expected -, *, or +).
```

Next, [Passes](passes.md) shows what each pass changes.
