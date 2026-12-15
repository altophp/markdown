# Performance

The cost of a call depends on the path it takes. Create the factory once, then
pick the narrowest path that does the job.

```php
use Alto\Markdown\Markdown;

$markdown = Markdown::github();

foreach (['# One', '# Two'] as $source) {
    echo $markdown->toHtml($source."\n");
}
```

```html
<h1>One</h1>
<h1>Two</h1>
```

## Reuse the factory

Each call to `Markdown::github()`, `gfm()`, or `commonmark()` builds a new
factory, and building one costs more than converting a short string. Keep one
factory per profile, for example as a service in your container, and add
extensions to it once with `with()`.

## Choose the right path

| Need | API |
| --- | --- |
| Convert once | `$markdown->toHtml($source)` |
| Convert an inline-only field | `$markdown->toInlineHtml($source)` |
| Query, lint, or edit | `$markdown->fromString($source)` |
| Render an existing document | `$document->toHtml()` |
| Keep edited source | `$document->toMarkdown()` |

## Convert without a document

Direct conversion is the cheapest way to get HTML once. A document costs more
to create, then reuses its parsed model across every later query, edit, and
render: from the second render on, the document is the faster path.

`toInlineHtml()` reads inline syntax only. Use it for fields that hold one
line of rich text, such as labels and titles.

## Read collections lazily

Query results stay lazy until you consume them. `first()` stops at the first
match, while `all()` and `count()` walk the whole collection: reach for
`first()` whenever one handle answers the question.

## Bound the work

For input from users, set the parse limits of `ParseOptions` so the cost of a
request stays bounded. [Validate](security/validate.md) lists them.

Continue with [Errors](errors.md).
