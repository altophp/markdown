# Policies

An `HtmlPolicy` decides what happens to raw HTML and to link and image URLs.
Pass it through `RenderOptions`.

## Choose a policy

| Policy | Authored HTML | URL filtering | Use it for |
| --- | --- | --- | --- |
| `HtmlPolicy::safe()` | Escaped | Yes | Untrusted input, the default |
| `HtmlPolicy::curated()` | Sanitized | Yes | Common document HTML |
| `HtmlPolicy::spec()` | Passed through | No | Trusted input and conformance |

`spec()` is no sanitizer: keep it for input you fully trust. [Sanitize](sanitize.md)
covers `curated()`.

## Raw HTML

`withRawHtml()` sets what happens to HTML blocks and inline HTML:

- `RawHtmlPolicy::Escape` shows it as text, the default of `safe()`;
- `RawHtmlPolicy::Strip` removes it;
- `RawHtmlPolicy::Allow` passes it through.

## URL schemes

`safe()` allows `http`, `https`, `mailto`, and `tel`, plus relative paths and
fragments. A link with any other scheme keeps its text and loses its
destination.

`withAllowedSchemes()` replaces the list, and `allowingScheme()` adds one.

## A stricter policy

This policy keeps only `https` links and removes raw HTML:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\HtmlPolicy;
use Alto\Markdown\Render\RawHtmlPolicy;
use Alto\Markdown\Render\RenderOptions;

$policy = HtmlPolicy::safe()
    ->withAllowedSchemes('https')
    ->withRawHtml(RawHtmlPolicy::Strip);

echo Markdown::github()->toHtml(
    "See [site](http://example.com).\n\n<b>Hi</b> there\n",
    renderOptions: new RenderOptions(htmlPolicy: $policy),
);
```

```html
<p>See <a href="">site</a>.</p>
<p>Hi there</p>
```
