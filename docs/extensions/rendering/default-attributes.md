# Default attributes

`DefaultAttributesExtension` adds HTML attributes of your choice to native
Markdown elements, by node kind, and adds no syntax for authors:

```php
use Alto\Markdown\Extension\DefaultAttributes\DefaultAttributesExtension;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new DefaultAttributesExtension([
    'paragraph' => [
        'class' => ['prose', 'content'],
        'data-kind' => 'body',
    ],
    'link' => [
        'class' => 'link',
        'target' => '_self',
    ],
    'image' => [
        'loading' => 'lazy',
    ],
]));

echo $markdown->toHtml("Read [Alto](https://altophp.com).\n\n![Logo](logo.png)\n");
```

```html
<p class="prose content" data-kind="body">Read <a href="https://altophp.com" class="link" target="_self">Alto</a>.</p>
<p class="prose content" data-kind="body"><img src="logo.png" alt="Logo" loading="lazy" /></p>
```

## Options

`new DefaultAttributesExtension(array $attributes)` maps node kinds to
attributes:

- each value is a string, or a boolean: `true` writes the attribute without a
  value, `false` leaves it out;
- `class` also accepts a list of strings, and duplicate classes collapse into
  one.

The kinds are `paragraph`, `atx-heading`, `setext-heading`, `indented-code`,
`fenced-code`, `block-quote`, `list`, `list-item`, `thematic-break`,
`hard-break`, `code-span`, `emphasis`, `strong`, `link`, `image`, and
`autolink`. The GFM and GitHub profiles add `strikethrough` and `gfm:table`,
and the GitHub profile adds `github:alert`.

## Precedence

Attributes that the Markdown element produces, such as the `href` of a link,
win over your defaults. Default classes come first and merge with native or
authored classes.

## Limits and failures

`InvalidExtensionException`, from `Alto\Markdown\Exception`, is thrown:

- when you create the extension with an unknown kind, or a value that is
  neither a string nor a boolean;
- when `with()` adds it to a profile that lacks the kind, such as `gfm:table`
  on `Markdown::commonmark()`.

## Security

The map is trusted application code, and it may add any attribute, such as
`style`. URL attributes still follow the active HTML policy. Use
`HtmlPolicy::curated()` when the final fragment must keep only an allowlist of
attributes.

Next, [External links](external-links.md) mark outbound links.
