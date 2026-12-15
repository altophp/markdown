# CommonMark

The `commonmark` profile reads [CommonMark 0.31.2](https://spec.commonmark.org/0.31.2/)
and nothing else. Use it when the Markdown must render the same way in every
tool that follows the specification.

## Render CommonMark

### Render a string

```php
use Alto\Markdown\Markdown;

$markdown = Markdown::commonmark();

echo $markdown->toHtml(<<<'MD'
# Release notes

- Faster *parsing*
- Read the [changelog](https://example.com/changelog)
MD);
```

```html preview
<h1>Release notes</h1>
<ul>
<li>Faster <em>parsing</em></li>
<li>Read the <a href="https://example.com/changelog">changelog</a></li>
</ul>
```

### Supported syntax

Blocks: ATX and setext headings, paragraphs, block quotes, bullet and ordered
lists, fenced and indented code, thematic breaks, HTML blocks, and link
reference definitions.

Inlines: emphasis, strong emphasis, links, images, code spans, `<...>`
autolinks, raw HTML, entities, backslash escapes, and hard line breaks.

All 652 specification examples pass.

## Syntax left as text

### GitHub extensions

Task markers, tildes, bare domains, and pipe tables stay in the text exactly as
written:

```php
use Alto\Markdown\Markdown;

echo Markdown::commonmark()->toHtml(<<<'MD'
- [x] ~~Draft~~ done
- See www.example.com

| Name | Value |
| --- | --- |
| Alto | Fast |
MD);
```

```html preview
<ul>
<li>[x] ~~Draft~~ done</li>
<li>See www.example.com</li>
</ul>
<p>| Name | Value |
| --- | --- |
| Alto | Fast |</p>
```

The same source rendered with [GFM](gfm.md) produces a checkbox, a link, and a
table.

### Front matter and alerts

A leading `---` block is a thematic break followed by its content, and a
`> [!NOTE]` line starts an ordinary block quote. Use [GitHub](github.md) to
read both.

## Choose CommonMark

Pick this profile for content that leaves your application: comments, feeds,
exports, or text that another CommonMark parser reads later. Pick
[GFM](gfm.md) when authors expect tables and task lists, and
[GitHub](github.md) for repository files.
