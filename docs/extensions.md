# Extensions

Extensions add syntax, rendering, and resource-backed content to a factory
profile. Install the ones your document format needs:

```php
use Alto\Markdown\Extension\Footnote\FootnoteExtension;
use Alto\Markdown\Extension\Highlight\HighlightExtension;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(
    new FootnoteExtension(),
    new HighlightExtension(),
);

echo $markdown->toHtml("Read the ==release notes==[^1].\n\n[^1]: Published every month.\n");
```

```html preview
<p>Read the <mark>release notes</mark><sup id="fnref-1"><a href="#fn-1" role="doc-noteref">1</a></sup>.</p>
<div class="footnotes" role="doc-endnotes">
<hr />
<ol>
<li id="fn-1" role="doc-endnote">
<p>Published every month. <a href="#fnref-1" role="doc-backlink">↩</a></p>
</li>
</ol>
</div>
```

## How extensions apply

`with()` returns a new factory and keeps the original as it was. It compiles
the definitions of every extension once, so a misconfigured extension fails
there, before any document is parsed. Every document from the new factory
uses the extensions: parsing, rendering, linting, formatting, and statistics.

Extensions run as trusted application code. The bundled ones escape what
they emit, follow the active HTML policy, and read resources only through a
resolver you inject.

## Bundled extensions

- [Syntax](extensions/syntax.md): new Markdown constructs for authors.
- [Rendering](extensions/rendering.md): control of the generated HTML.
- [Resources](extensions/resources.md): content read from files or services.

## Build your own

- [Extension points](extensions/extension-points.md): every contract and its
  method.
- [Custom extensions](extensions/custom.md): a decorator, an inline syntax,
  and a metric of your own.

Next, browse [Syntax](extensions/syntax.md) for the constructs authors can
write.
