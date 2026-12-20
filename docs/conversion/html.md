# HTML

Render Markdown as HTML from the factory in one call, or from a document you
hold.

```php
use Alto\Markdown\Markdown;

echo Markdown::github()->toHtml("# Release notes\n\nEverything works.\n");
```

```html
<h1>Release notes</h1>
<p>Everything works.</p>
```

The output is safe by default: raw HTML is escaped and unsafe URL schemes are
filtered. Each argument below changes one part of that result.

## Render from the factory

`MarkdownFactory::toHtml()` parses, renders, and returns a `string`, as the
first example shows. It takes three arguments:

- `string $source`;
- `?ParseOptions $parseOptions = null`, the [parse limits](../security/validate.md);
- `?RenderOptions $renderOptions = null`.

Pass render options by name, `renderOptions:`, to skip the parse options.
Create the factory once and reuse it across calls.

## Render a document

`MarkdownDocument::toHtml(?RenderOptions $options = null): string` renders the
current state of the document, pending edits included. The argument is named
`options:` here:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString("# Release notes\n\nEverything works.\n");
$document->title()?->rename('Changelog');

echo $document->toHtml();
```

```html
<h1>Changelog</h1>
<p>Everything works.</p>
```

The same profile produces the same HTML through the factory and through a
document.

## Render an inline fragment

`toInlineHtml()` renders labels, comments, and other short fields as bare
inline HTML. It takes the same arguments as `toHtml()`:

```php
use Alto\Markdown\Markdown;

echo Markdown::github()->toInlineHtml('Read **carefully** in [the guide](/guide).')."\n";
```

```html
Read <strong>carefully</strong> in <a href="/guide">the guide</a>.
```

The inline lane reads inline syntax only:

- Block syntax stays text: `# Title` and `- item` come out as written.
- Newlines and blank lines pass through, and a line that ends with two spaces
  becomes `<br />`.
- Reference definitions stay text, so `[label][ref]` remains literal.
- Inline extensions, such as GFM autolinks and strikethrough, and the HTML
  policy apply as in `toHtml()`.

## Choose render options

`Alto\Markdown\Render\RenderOptions` takes three named arguments, all
`null` by default:

- `htmlPolicy: ?HtmlPolicy`: what happens to raw HTML and URLs. `null` means
  `HtmlPolicy::safe()`.
- `style: ?MarkdownStyle`: the Markdown style of [normalized output](markdown.md).
  HTML ignores it.
- `targetProfile: ?Profile`: read by fragment rendering only; leave it `null`.

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\HtmlPolicy;
use Alto\Markdown\Render\RawHtmlPolicy;
use Alto\Markdown\Render\RenderOptions;

$options = new RenderOptions(
    htmlPolicy: HtmlPolicy::safe()->withRawHtml(RawHtmlPolicy::Strip),
);

echo Markdown::github()->toHtml("Hello <b>world</b>.\n", renderOptions: $options);
```

```html
<p>Hello world.</p>
```

[Policies](../security/policies.md) lists every policy. A render that needs
the DOM extension without it, or receives invalid state, throws
`Alto\Markdown\Exception\RenderException`.

Continue with [Markdown](markdown.md).
