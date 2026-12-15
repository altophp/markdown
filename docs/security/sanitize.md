# Sanitize

`HtmlPolicy::curated()` keeps the common HTML of a document and removes the
rest. It sanitizes the complete rendered fragment, so it covers core and
extension output alike.

## Keep document HTML

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\HtmlPolicy;
use Alto\Markdown\Render\RenderOptions;

echo Markdown::github()->toHtml(
    '<h1 onclick="alert(1)">Title</h1><script>alert(1)</script>',
    renderOptions: new RenderOptions(htmlPolicy: HtmlPolicy::curated()),
);
```

```html
<h1>Title</h1>
```

The curated policy removes scripts, event handlers, SVG, MathML, unsafe URLs,
and unsupported attributes. It requires PHP's DOM extension and leaves the
Markdown source untouched.

## Bring your own sanitizer

`withSanitizer()` replaces the built-in sanitizer with an audited one of your
own. An `HtmlSanitizer` receives the complete fragment and the policy, and
returns a `cacheKey()` that changes whenever its rules change.

## Extension output

Installed extensions are trusted PHP code. A custom HTML renderer returns
markup, and `safe()` keeps that markup as returned.

### Escape every value

An extension renderer passes every dynamic value through `escapeText()`,
`escapeAttribute()`, or `escapeUrl()` from its output context. Use
`curated()` when extension output needs a boundary of its own.

### Attributes

The default-attributes extension escapes values and filters configured `href`
and `src` URLs. It also lets the application add `style`, event, and other
attributes; `curated()` removes the unsupported ones.

`AttributesExtension` accepts from authors only the names in
`AttributesPolicy`: `id` and `class` by default. Event attributes can never be
enabled, URLs follow the active policy, and parser limits bound their number
and size.

## Generated HTML

### Tables of contents

`safe()` keeps the `<nav>` wrapper and heading IDs. `curated()` keeps the list
and removes the wrapper and target IDs, which leaves the links inert.

### Footnotes

Footnote links are numeric fragments. `curated()` keeps their IDs, roles, and
`footnotes` class. Footnote content follows the active policy, like the rest
of the document.

### Tabs

Tab titles are escaped text, panel bodies follow the active policy, and no
script is emitted. `curated()` keeps Alto's tab IDs, fragment links, and
classes, and every panel stays readable without JavaScript.
