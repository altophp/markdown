# Edit content

Typed handles change one piece of a document, a section, a heading, a code
block, a link, or the front matter, and leave every other byte as it was.

## Sections

A section is a heading and the content under it:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(
    "# Guide\n\n## Install\n\nOld instructions.\n",
);

$document->section('Install')->replaceBody("Run Composer.\n");
```

`title()` and `exists()` read a section; `rename()`, `append()`, `prepend()`,
`replaceBody()`, and `remove()` change it.

## Typed nodes

| Content | Read | Change |
| --- | --- | --- |
| `Heading` | `level()`, `text()` | `rename()` |
| `CodeBlock` | `language()`, `code()` | `setLanguage()`, `replaceCode()` |
| `Link` | `text()`, `destination()`, `titleAttribute()` | `setDestination()`, `setTitleAttribute()` |
| `Image` | `altText()`, `destination()` | `setDestination()`, `setAltText()` |
| `FrontMatter` | `content()`, `fence()`, `decode()` | `replaceContent()` |

Whole blocks move, clone, and wrap through their own handle: see
[Rearrange](rearrange.md).

## Code blocks

- A language change keeps the fence, the rest of the info string, the code, and
  its line endings.
- Indented code has no language token: `setLanguage()` rejects it.

## Links and front matter

- Changing one reference-style link turns that use into inline syntax. The
  shared definition stays as it was.
- Front matter stays opaque. `decode()` hands it to an application decoder, and
  `replaceContent()` changes only the bytes between its fences.
