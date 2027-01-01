# GitHub

The `github` profile reads Markdown the way GitHub shows repository files:
everything in [GFM](gfm.md), plus alerts and any front matter block.

```php
use Alto\Markdown\Markdown;

$markdown = Markdown::github();

echo $markdown->toHtml(<<<'MD'
> [!WARNING]
> Back up the database first.
MD);
```

```html preview
<div class="markdown-alert markdown-alert-warning">
<p class="markdown-alert-title">Warning</p>
<p>Back up the database first.</p>
</div>
```

## Alerts

### Alert types

A block quote whose first line is an alert marker becomes an alert. Five
markers exist: `[!NOTE]`, `[!TIP]`, `[!IMPORTANT]`, `[!WARNING]`, and
`[!CAUTION]`.

- The class is `markdown-alert-` plus the lowercase name, such as
  `markdown-alert-tip`.
- The title is the capitalized name, such as `Tip`.
- The HTML carries classes and no styles: your stylesheet decides how each
  alert looks.

### Alerts in containers

An alert inside a list item or another container renders the same way:

```php
use Alto\Markdown\Markdown;

echo Markdown::github()->toHtml(<<<'MD'
- Upgrade steps

  > [!TIP]
  > Run the tests first.
MD);
```

```html preview
<ul>
<li>
<p>Upgrade steps</p>
<div class="markdown-alert markdown-alert-tip">
<p class="markdown-alert-title">Tip</p>
<p>Run the tests first.</p>
</div>
</li>
</ul>
```

### Marker rules

- Marker names are case-insensitive. Both `[!NOTE]` and `[!note]` start a note.
  An unknown marker such as `[!FOO]` leaves the block quote intact.
- Text after the marker on the same line becomes the first line of the alert
  body.
- An alert with only its marker renders its title alone.
- Under `commonmark` and `gfm`, every alert stays a block quote that starts
  with its marker.

## Front matter

A block that starts the document with `---` or `+++` and closes with the same
fence is front matter, whatever its content:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(<<<'MD'
---
Intro
---

# Guide
MD);

echo $document->frontMatter()?->content();
echo $document->toHtml();
```

```text
Intro
<h1>Guide</h1>
```

The `gfm` profile reads this block as a thematic break and a heading, because
it requires a key on the first line. [Front matter](front-matter.md) covers both rules,
with reading and decoding.

Alerts and front matter are GitHub platform behavior beyond the GFM
specification. For content without them, [GFM](gfm.md) is the narrower
choice. Continue with [Front matter](front-matter.md).
