# Performance

The cost of a call depends on the path it takes. Pick the narrowest path that
does the job.

## Choose the right path

| Need | API |
| --- | --- |
| Convert once | `Markdown::github()->toHtml($source)` |
| Convert an inline-only field | `Markdown::github()->toInlineHtml($source)` |
| Query, lint, or edit | `Markdown::github()->fromString($source)` |
| Render an existing document | `$document->toHtml()` |
| Preserve edited source | `$document->toMarkdown()` |

## Convert without a document

Direct conversion skips the document workspace. A document costs more to
create, then reuses its parsed representation and inline caches across every
later query, edit, and render.

Inline conversion also skips the block scanner: it never creates paragraph,
heading, list, or reference-definition nodes. Keep it for rich-text fields
that are already scoped to one line, and use document conversion for
everything else.

## Read collections lazily

Query results stay lazy until you consume them. `first()` stops at the first
match, while `all()` and `count()` walk the whole collection, so reach for
`first()` whenever one handle answers the question.
