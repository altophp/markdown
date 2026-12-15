# Passes

`format()` runs ten built-in passes. Each one reads one `MarkdownStyle`
option.

## Markers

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

### no-trailing-spaces

Strips spaces and tabs at the end of lines. Two spaces before a line break
mark a hard break, so a longer run is cut back to two and the break survives.
Switch: `removeTrailingSpaces`.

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

Ends the file with exactly one newline, in the line ending the file already
uses. Switch: `finalNewline`.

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
