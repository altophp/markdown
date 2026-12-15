# Highlight

`HighlightExtension` lets authors mark text with `==`, rendered as the
semantic `<mark>` element:

```php
use Alto\Markdown\Extension\Highlight\HighlightExtension;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new HighlightExtension());

echo $markdown->toHtml("Review the ==important change== before merging.\n");
```

```html preview
<p>Review the <mark>important change</mark> before merging.</p>
```

## Syntax

The opening and closing `==` sit on the same line, and the content starts and
ends with a non-space character.

### Plain-text content

The content is plain text: Markdown inside the delimiters stays as written,
and HTML-sensitive characters are escaped:

```markdown
==**important** and <safe>==
```

```html
<p><mark>**important** and &lt;safe&gt;</mark></p>
```

## Limits

An empty pair, a pair split across lines, escaped delimiters, and delimiters
inside code spans stay as literal text.

## Security

Highlighted content is escaped as text, and the extension reads only the
document.

Next, [Mentions](mentions.md) turn `@name` into links.
