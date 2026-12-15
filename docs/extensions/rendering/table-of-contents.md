# Table of contents

`TableOfContentsExtension` replaces an `@toc` marker with an outline of the
document's headings, and gives each heading a stable `id`:

```php
use Alto\Markdown\Extension\TableOfContents\TableOfContentsExtension;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new TableOfContentsExtension());

echo $markdown->toHtml(<<<'MD'
# Guide

@toc {min: 2}

## Intro *now*

### Use [`it`](https://example.com)
MD);
```

```html preview
<h1 id="guide">Guide</h1>
<nav class="table-of-contents" id="toc">
<ul>
<li><a href="#intro-now">Intro now</a>
<ul>
<li><a href="#use-it">Use it</a></li>
</ul>
</li>
</ul>
</nav>
<h2 id="intro-now">Intro <em>now</em></h2>
<h3 id="use-it">Use <a href="https://example.com"><code>it</code></a></h3>
```

## Syntax

The marker stands on its own line and may end with local options in braces:

- `min` and `max` (1 to 6): the heading levels in this outline;
- `ordered` (`true` or `false`): a numbered list.

```markdown
@toc {min: 2, max: 3, ordered: true}
```

Only root headings enter the outline. Headings inside block quotes, lists,
and extension containers still get an `id`. Several markers share one set of
heading IDs, and each `<nav>` gets its own `id`: `toc`, then `toc-1`.
`toMarkdown()` keeps the marker.

## Options

`new TableOfContentsExtension(?TableOfContentsPolicy $policy = null)` takes a
policy of document-wide defaults:

- `minLevel`, `maxLevel` (`int`, defaults `1` and `6`);
- `style` (`TableOfContentsStyle`, default `Bullet`): `Bullet` or `Ordered`;
- `htmlClass` (`string`, default `'table-of-contents'`): class of the `<nav>`,
  up to 256 bytes;
- `id` (`string`, default `'toc'`): `id` of the first `<nav>`, up to 128
  bytes without whitespace;
- `title` (`?string`, default `null`): a visible title, up to 512 bytes;
- `marker` (`string`, default `'@toc'`): from 1 to 64 visible ASCII bytes;
  braces are reserved for options.

```php
use Alto\Markdown\Extension\TableOfContents\TableOfContentsExtension;
use Alto\Markdown\Extension\TableOfContents\TableOfContentsPolicy;
use Alto\Markdown\Extension\TableOfContents\TableOfContentsStyle;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new TableOfContentsExtension(new TableOfContentsPolicy(
    minLevel: 2,
    maxLevel: 3,
    style: TableOfContentsStyle::Ordered,
    htmlClass: 'contents',
    id: 'contents',
    title: 'On this page',
    marker: '[[toc]]',
)));

echo $markdown->toHtml("# Guide\n\n[[toc]]\n\n## Install\n\n### Requirements\n\n## Usage\n");
```

```html preview
<h1 id="guide">Guide</h1>
<nav class="contents" id="contents">
<p class="table-of-contents-title">On this page</p>
<ol>
<li><a href="#install">Install</a>
<ol>
<li><a href="#requirements">Requirements</a></li>
</ol>
</li>
<li><a href="#usage">Usage</a></li>
</ol>
</nav>
<h2 id="install">Install</h2>
<h3 id="requirements">Requirements</h3>
<h2 id="usage">Usage</h2>
```

## With other features

[Heading levels](heading-levels.md) set the levels the outline sees.
[Heading permalinks](heading-permalinks.md#with-a-table-of-contents) can point
at the same IDs.

## Limits and failures

- A marker with invalid options, such as `{min: 9}`, stays as literal text
  and applies none of its options.
- A marker that matches no heading renders as empty output.
- An invalid policy value throws `InvalidExtensionException`, from
  `Alto\Markdown\Exception`, when you create the policy.

## Security

Titles, classes, IDs, heading text, and fragments are escaped through the
active HTML output context.

Next, [Resources](../resources.md) bring files and services into a document.
