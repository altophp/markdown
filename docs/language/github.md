# GitHub

The `github` profile reads Markdown the way GitHub shows repository files:
everything in [GFM](gfm.md), plus alerts and any front matter block.

## Alerts

### Render an alert

A block quote whose first line is an alert marker becomes an alert:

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

The HTML carries classes and no styles: your stylesheet decides how each alert
looks.

### Alert types

GitHub defines five alerts. The marker is written in uppercase:

| Marker | Class | Title |
| --- | --- | --- |
| `[!NOTE]` | `markdown-alert-note` | Note |
| `[!TIP]` | `markdown-alert-tip` | Tip |
| `[!IMPORTANT]` | `markdown-alert-important` | Important |
| `[!WARNING]` | `markdown-alert-warning` | Warning |
| `[!CAUTION]` | `markdown-alert-caution` | Caution |

### Alerts in containers

An alert inside a list item or another container renders the same way.

### Narrower profiles

Under `commonmark` and `gfm`, the same source stays a block quote that starts
with `[!WARNING]`.

## Front matter

### Any block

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

### Compared with GFM

The [GFM](gfm.md) profile reads this block as a thematic break and a heading,
because its first line is not a key. [Front matter](front-matter.md) covers
reading and decoding.

## Choose GitHub

Pick this profile for README files, changelogs, and documentation stored in a
repository. Alerts and front matter are GitHub platform behavior outside the
GFM specification, covered by dedicated fixtures. For content without them,
[GFM](gfm.md) is the narrower choice.
