# Passes

`format()` runs ten built-in passes, grouped on this page by what they
change. Each pass reads its choices from the `MarkdownStyle` you pass,
described in [Style](style.md):

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("#   Guide\n\n* One\n* Two\n\n\n\n~~~php\necho 1;\n~~~");

$document->format();

echo $document->toMarkdown();
```

````markdown
# Guide

- One
- Two

```php
echo 1;
```
````

## Markers

The marker passes always run. To keep a marker, set the style to it.

### bullet-marker

Sets the marker of bullet lists from `bulletMarker`.

```markdown
* One
* Two
```

becomes:

```markdown
- One
- Two
```

### ordered-list-delimiter

Sets the character after each number from `orderedListDelimiter`.

```markdown
1) First
2) Second
```

becomes:

```markdown
1. First
2. Second
```

### fence-marker

Sets the character of code fences from `fenceMarker`.

````markdown
~~~php
echo 1;
~~~
````

becomes:

````markdown
```php
echo 1;
```
````

## Spacing

Each spacing pass has a switch in the style, `true` by default.

### no-trailing-spaces

Strips spaces and tabs at the end of lines. Two spaces before a line break
mark a hard break, so a longer run is cut back to two and the break survives.
Switch: `removeTrailingSpaces`.

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("Hard   \nbreak and tab\t\nEnd.\n");

var_export($document->format()->toMarkdown());
echo "\n";
```

```text
'Hard  
break and tab
End.
'
```

### atx-heading-spacing

Leaves one space after the `#` marker of a heading. Switch:
`normalizeHeadingSpacing`.

```markdown
#   Title
```

becomes:

```markdown
# Title
```

### fence-info-spacing

Removes the spaces between a fence and its language. Switch:
`normalizeFenceInfoSpacing`.

````markdown
```   php
echo 1;
```
````

becomes:

````markdown
```php
echo 1;
```
````

### reference-definition-spacing

Leaves one space after the colon of a single-line reference definition.
Switch: `normalizeReferenceDefinitionSpacing`.

```markdown
[docs]:   https://example.com
```

becomes:

```markdown
[docs]: https://example.com
```

### blank-lines

Collapses a run of blank lines between top-level blocks into one. Switch:
`normalizeBlankLines`.

```markdown
Paragraph.



Another.
```

becomes:

```markdown
Paragraph.

Another.
```

### final-newline

Ends the file with exactly one newline, in the line ending the file uses.
Switch: `finalNewline`.

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("One.\r\nTwo.\r\n\r\n\r\n");

echo json_encode($document->format()->toMarkdown())."\n";
```

```text
"One.\r\nTwo.\r\n"
```

## Tables

### table-delimiter

Rewrites top-level GFM tables in the layout chosen by `tableStyle`. Switch:
`normalizeTableDelimiters`.

```markdown
| Name | Score |
|:-|-:|
| Élodie | 7 |
```

becomes, with the default compact layout:

```markdown
| Name | Score |
| :--- | ---: |
| Élodie | 7 |
```

[Style](style.md#aligned-tables) shows the aligned layout.

Next, [Custom passes](custom-passes.md) adds a pass of your own.
