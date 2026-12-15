# GFM - GitHub Flavored Markdown

The `gfm` profile reads [GitHub Flavored Markdown 0.29](https://github.github.com/gfm/):
CommonMark plus tables, task lists, strikethrough, extended autolinks, and the
raw HTML tag filter. It also reads metadata front matter.

## Render GFM

```php
use Alto\Markdown\Markdown;

$markdown = Markdown::gfm();

echo $markdown->toHtml(<<<'MD'
- [x] ~~Draft~~ done
- See www.example.com

| Name | Value |
| --- | --- |
| Alto | Fast |
MD);
```

```html preview
<ul>
<li><input checked="" disabled="" type="checkbox"> <del>Draft</del> done</li>
<li>See <a href="http://www.example.com">www.example.com</a></li>
</ul>
<table>
<thead>
<tr>
<th>Name</th>
<th>Value</th>
</tr>
</thead>
<tbody>
<tr>
<td>Alto</td>
<td>Fast</td>
</tr>
</tbody>
</table>
```

## Extensions

### Tables

A header row, a delimiter row, then body rows. Colons in the delimiter row
align a column:

```php
use Alto\Markdown\Markdown;

echo Markdown::gfm()->toHtml(<<<'MD'
| Package | Version |
| :--- | ---: |
| alto/markdown | 1.0 |
MD);
```

```html preview
<table>
<thead>
<tr>
<th align="left">Package</th>
<th align="right">Version</th>
</tr>
</thead>
<tbody>
<tr>
<td align="left">alto/markdown</td>
<td align="right">1.0</td>
</tr>
</tbody>
</table>
```

### Task lists

A list item that starts with `[ ]` or `[x]` renders a disabled checkbox.

### Strikethrough

Text between `~~` renders as deleted text.

### Extended autolinks

Bare `www.` domains, `http://` and `https://` URLs, and email addresses become
links without angle brackets:

```php
use Alto\Markdown\Markdown;

echo Markdown::gfm()->toHtml(
    "Mail hi@example.com or see https://example.com.\n",
);
```

```html preview
<p>Mail <a href="mailto:hi@example.com">hi@example.com</a> or see <a href="https://example.com">https://example.com</a>.</p>
```

### Tag filter

The default HTML policy escapes all raw HTML, so the filter changes nothing
there. When an application passes raw HTML through, GFM still neutralizes
`title`, `textarea`, `style`, `xmp`, `iframe`, `noembed`, `noframes`,
`script`, and `plaintext`:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\HtmlPolicy;
use Alto\Markdown\Render\RenderOptions;

$options = new RenderOptions(htmlPolicy: HtmlPolicy::spec());

echo Markdown::gfm()->toHtml(
    "<strong>Bold</strong> and <title>Page</title>\n",
    renderOptions: $options,
);
```

```html preview
<p><strong>Bold</strong> and &lt;title>Page&lt;/title></p>
```

[Security](../security.md) explains the HTML policies.

## Front matter

### Metadata blocks

A `---` or `+++` block at the very start of the document is front matter when
its first meaningful line is a key: `title: Guide` under `---`, or
`title = "Guide"` under `+++`. It does not render:

```php
use Alto\Markdown\Markdown;

$document = Markdown::gfm()->fromString(<<<'MD'
---
title: Guide
---

# Guide
MD);

echo $document->frontMatter()?->content();
echo $document->toHtml();
```

```text
title: Guide
<h1>Guide</h1>
```

### Other blocks

Any other block keeps its GFM meaning, so `---`, `Intro`, `---` is a thematic
break and a heading. The [GitHub](github.md) profile reads that block as front
matter. [Front matter](front-matter.md) covers reading and decoding.

## Conformance

All 672 GFM specification examples are checked. Three examples fail on
purpose: the specification copies the CommonMark autolink section, where a
bare URL stays text, then its extension section links it. Alto follows the
extension.
