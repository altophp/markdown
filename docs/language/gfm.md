# GFM - GitHub Flavored Markdown

The `gfm` profile reads [GitHub Flavored Markdown 0.29](https://github.github.com/gfm/):
CommonMark plus tables, task lists, strikethrough, extended autolinks, and the
raw HTML tag filter. It also reads metadata front matter.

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

### Task lists and strikethrough

A list item that starts with `[ ]` or `[x]` renders a disabled checkbox, and
text between `~~` renders as deleted text, as the first example shows.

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

```html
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

### Extended autolinks

Bare `www.` domains, `http://` and `https://` URLs, and email addresses become
links without angle brackets:

```php
use Alto\Markdown\Markdown;

echo Markdown::gfm()->toHtml(
    "Mail hi@example.com or see https://example.com.\n",
);
```

```html
<p>Mail <a href="mailto:hi@example.com">hi@example.com</a> or see <a href="https://example.com">https://example.com</a>.</p>
```

The link stops before the trailing period.

### Tag filter

Under the default HTML policy all raw HTML is escaped, so the filter comes
into play once an application lets raw HTML through. GFM then neutralizes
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

```html
<p><strong>Bold</strong> and &lt;title>Page&lt;/title></p>
```

[Policies](../security/policies.md) explains the HTML policies.

## Front matter

A `---` or `+++` block at the very start of the document is front matter when
its first meaningful line is a key, such as `title: Guide`. It never renders.
Any other block keeps its GFM meaning. [Front matter](front-matter.md) covers
the exact rule, reading, and decoding.

[Compliance](compliance.md) reports the specification results. Continue with
[GitHub](github.md).
