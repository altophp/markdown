# Policies

An `Alto\Markdown\Render\HtmlPolicy` decides what happens to raw HTML and to
link and image URLs. Pass it through `RenderOptions`.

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

A policy is immutable: every `with` method returns a new policy.

## Choose a policy

- `HtmlPolicy::safe()`, the default: escapes raw HTML and filters URLs. Use it
  for untrusted input.
- `HtmlPolicy::curated()`: keeps common document HTML through a sanitizer and
  filters URLs. [Sanitize](sanitize.md) covers it.
- `HtmlPolicy::spec()`: passes raw HTML and every URL through, as the
  specifications require. Since it sanitizes nothing, keep it for input you
  fully trust and for conformance tests.

`HtmlPolicy::curated()` needs the DOM extension. If rendering raises
`Alto\Markdown\Exception\RenderException`, check the policy and the
extensions loaded by the PHP runtime serving the page.

## Raw HTML

`withRawHtml(RawHtmlPolicy $rawHtml)` sets what happens to HTML blocks and
inline HTML:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\HtmlPolicy;
use Alto\Markdown\Render\RawHtmlPolicy;
use Alto\Markdown\Render\RenderOptions;

$markdown = Markdown::github();

foreach ([RawHtmlPolicy::Escape, RawHtmlPolicy::Strip, RawHtmlPolicy::Allow] as $rawHtml) {
    echo $markdown->toHtml(
        "Say <b>hi</b>.\n",
        renderOptions: new RenderOptions(htmlPolicy: HtmlPolicy::safe()->withRawHtml($rawHtml)),
    );
}
```

```html
<p>Say &lt;b&gt;hi&lt;/b&gt;.</p>
<p>Say hi.</p>
<p>Say <b>hi</b>.</p>
```

- `RawHtmlPolicy::Escape` shows the HTML as text. It is the default of
  `safe()`.
- `RawHtmlPolicy::Strip` removes the tags and keeps inline text. An HTML block
  disappears whole.
- `RawHtmlPolicy::Allow` passes the HTML through untouched, attributes and
  their URLs included. Pair it with `curated()` or your own sanitizer
  whenever authors are untrusted.

## URL schemes

`safe()` and `curated()` allow `http`, `https`, `mailto`, and `tel`, plus
relative paths, fragments and scheme-relative URLs such as `//cdn.example.org/logo.png`.
A Markdown link or image with any other scheme
keeps its text and gets an empty destination.

- `withAllowedSchemes(string ...$schemes)` replaces the list. Relative paths
  and fragments stay allowed.
- `allowingScheme(string $scheme)` adds one scheme.
- `withoutSchemeRelativeUrls()` rejects destinations that supply a host
  without an explicit scheme. It turns on filtering with the current list,
  which is empty for `spec()`. Start with `safe()` or `curated()` to keep
  ordinary HTTPS links.
- `allowedSchemes(): array` returns the current list.
- `allowsUrl(string $url): bool` answers what rendering does with a URL under
  the policy. `spec()` filters nothing, so it accepts every URL.

```php
use Alto\Markdown\Render\HtmlPolicy;

foreach ([HtmlPolicy::safe(), HtmlPolicy::curated(), HtmlPolicy::spec()] as $policy) {
    echo var_export($policy->allowsUrl('javascript:alert(1)'), true), "\n";
}
```

```text
false
false
true
```

The scheme filter covers Markdown links and images. URLs inside raw HTML
follow the raw HTML policy.

Continue with [Sanitize](sanitize.md).
