# Passes

`format()` runs twelve built-in passes, grouped on this page by what they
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

## Paragraphs

These two passes lay out the lines of paragraphs, at the top level and inside
quotes and lists. Code, HTML, tables, headings and front matter are never
touched, and neither are code spans, inline HTML, images, autolinks and link
destinations inside a paragraph.

### paragraph-indent

Removes the leading whitespace Markdown ignores: the one to three spaces
before a paragraph, and the indentation of its continuation lines. In a quote
or a list, the line keeps the prefix its container needs. Switch:
`normalizeParagraphIndent`.

```markdown
   One line
       and its continuation
```

becomes:

```markdown
One line
and its continuation
```

A continuation line keeps its indentation when its first word would open a
block without it: `***`, `#`, `-`, `1.`, `>`, a fence, a table row or an HTML
block. Tabs and lazy continuation lines are left as written.

### paragraph-wrap

Rewraps each paragraph at `wrapWidth` characters. It joins the soft line
breaks of a paragraph, then breaks before the first word that would pass the
width. It does nothing while `wrapWidth` is `0`; the default is `80`.

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\MarkdownStyle;

$document = Markdown::github()->fromString(<<<'MD'
> A quote
> that is written on
> short lines, and that goes on long enough to need
> a few lines at a width of thirty.
MD);

$document->format(new MarkdownStyle(wrapWidth: 30));

echo $document->toMarkdown();
```

```markdown
> A quote that is written on
> short lines, and that goes on
> long enough to need a few
> lines at a width of thirty.
```

The width counts characters of the whole line, prefix included. The pass
follows these rules:

- A blank line ends a paragraph, so two paragraphs are never joined.
- A hard break (two or more spaces, or a backslash, before a line break) is
  kept, and the text on each side is wrapped on its own.
- A word longer than the width, such as a URL, stays whole on its own line.
- A line never starts with a word that would open a block (`-`, `+`, `*`,
  `1.`, `#`, `>`, `=`, `---`, a fence, `|`, or an HTML block tag). The
  previous word moves down with it, and when that is not possible the line
  runs long.
- A link text, emphasis and plain text may be broken. A code span, inline
  HTML, an image, an autolink and a link destination stay whole.
- A paragraph with a code span over several lines, and a paragraph that
  starts like a link reference definition (`[label]:`), are left as written.

The pass replaces `paragraph-indent` while `wrapWidth` is set, since it
rewrites the indentation itself.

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
