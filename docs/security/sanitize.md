# Sanitize

`HtmlPolicy::curated()` keeps the common HTML of a document and removes the
rest. It sanitizes the complete rendered fragment, so core and extension
output pass through the same allowlist.

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\HtmlPolicy;
use Alto\Markdown\Render\RenderOptions;

echo Markdown::github()->toHtml(
    "<h1 onclick=\"alert(1)\">Title</h1><script>alert(1)</script>\n",
    renderOptions: new RenderOptions(htmlPolicy: HtmlPolicy::curated()),
);
```

```html
<h1>Title</h1>
```

`curated()` lets raw HTML through, then removes scripts, event handlers, SVG,
MathML, unsafe URLs, and unsupported attributes. The Markdown source stays as
it was.

Use `HtmlPolicy::curated()->withoutSchemeRelativeUrls()` to reject URLs
such as `//example.org/file` in both Markdown and raw HTML. Explicit HTTPS
links and paths such as `/docs/` still work.

## Unclosed HTML

An unclosed `<style>`, `<script>`, `<iframe>`, `<textarea>` or HTML comment
can consume the rest of the fragment during HTML parsing. Removing that
element or comment also removes the text it consumed, even across blank lines.
For input where readers must see malformed markup and the text that follows,
use `HtmlPolicy::safe()` to escape raw HTML.

## Requirements

The curated sanitizer uses PHP's DOM extension. Without it, rendering throws
`Alto\Markdown\Exception\RenderException` with the message
`Curated HTML rendering requires the PHP DOM extension.`

## Bring your own sanitizer

`withSanitizer(HtmlSanitizer $sanitizer)` replaces the built-in sanitizer.
An `Alto\Markdown\Render\HtmlSanitizer` has two methods:

- `sanitize(string $html, HtmlPolicy $policy): string` receives the complete
  rendered fragment.
- `cacheKey(): string` returns a key that changes whenever its rules change.

This one decorates the built-in sanitizer and marks every link `nofollow`:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\CuratedHtmlSanitizer;
use Alto\Markdown\Render\HtmlPolicy;
use Alto\Markdown\Render\HtmlSanitizer;
use Alto\Markdown\Render\RenderOptions;

final readonly class NofollowSanitizer implements HtmlSanitizer
{
    public function sanitize(string $html, HtmlPolicy $policy): string
    {
        $clean = new CuratedHtmlSanitizer()->sanitize($html, $policy);

        return str_replace('<a href=', '<a rel="nofollow" href=', $clean);
    }

    public function cacheKey(): string
    {
        return 'nofollow-v1';
    }
}

$policy = HtmlPolicy::curated()->withSanitizer(new NofollowSanitizer());

echo Markdown::github()->toHtml(
    "See [the site](https://example.com) <i onclick=\"go()\">now</i>.\n",
    renderOptions: new RenderOptions(htmlPolicy: $policy),
);
```

```html
<p>See <a rel="nofollow" href="https://example.com">the site</a> <i>now</i>.</p>
```

Use an audited sanitizer for anything beyond such small changes.

## Extension output

Installed extensions are trusted PHP code. Under `safe()`, the markup a custom
HTML renderer returns stays as returned.

- An extension renderer passes every dynamic value through `escapeText()`,
  `escapeAttribute()`, or `escapeUrl()` for its output context.
- Use `curated()` when extension output needs a boundary of its own.
- The default attributes extension escapes values and filters configured
  `href` and `src` URLs. It also lets the application add `style`, event, and
  other attributes, which `curated()` then removes.
- `AttributesExtension` accepts from authors only the names in
  `AttributesPolicy`, `id` and `class` by default. Event attributes stay
  forbidden, URLs follow the active policy, and parser limits bound their
  number and size.

## Generated HTML

- Tables of contents: `safe()` keeps the `<nav>` wrapper and heading IDs.
  `curated()` keeps the list and removes the wrapper and the target IDs, so
  the links lose their targets.
- Footnotes: links are numeric fragments, and `curated()` keeps their IDs,
  roles, and `footnotes` class. Footnote content follows the active policy.
- Tabs work with no script: titles are escaped text, and panel bodies follow
  the active policy. `curated()` keeps Alto's tab IDs, fragment links, and
  classes, and with JavaScript off every panel stays readable.

Continue with [Validate](validate.md).
