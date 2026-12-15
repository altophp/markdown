# CommonMark

The `commonmark` profile reads exactly [CommonMark 0.31.2](https://spec.commonmark.org/0.31.2/).
Use it when the Markdown must render the same way in every tool that follows
the specification.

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

## Supported syntax

Blocks: ATX and setext headings, paragraphs, block quotes, bullet and ordered
lists, fenced and indented code, thematic breaks, HTML blocks, and link
reference definitions.

Inlines: emphasis, strong emphasis, links, images, code spans, `<...>`
autolinks, raw HTML, entities, backslash escapes, and hard line breaks.

[Compliance](compliance.md) reports the specification results.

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

A leading `---` is a thematic break, and the closing `---` turns the line
above it into a setext heading. A `> [!NOTE]` line starts an ordinary block
quote:

```php
use Alto\Markdown\Markdown;

echo Markdown::commonmark()->toHtml(<<<'MD'
---
title: Guide
---

> [!NOTE]
> Read this.
MD);
```

```html preview
<hr />
<h2>title: Guide</h2>
<blockquote>
<p>[!NOTE]
Read this.</p>
</blockquote>
```

The [GitHub](github.md) profile reads both as front matter and an alert.

Continue with [GitHub Flavored Markdown](gfm.md).
