# Heading permalinks

`HeadingPermalinkExtension` gives each heading a stable slug and a permalink
anchor that readers can copy:

```php
use Alto\Markdown\Extension\HeadingPermalink\HeadingPermalinkExtension;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new HeadingPermalinkExtension());

echo $markdown->toHtml("# Hello, **world!**\n\n## Hello world\n");
```

```html
<h1><a id="content-hello-world" href="#content-hello-world" class="heading-permalink" aria-hidden="true" title="Permalink">¶</a>Hello, <strong>world!</strong></h1>
<h2><a id="content-hello-world-1" href="#content-hello-world-1" class="heading-permalink" aria-hidden="true" title="Permalink">¶</a>Hello world</h2>
```

## Slugs

The slug uses the heading text, including code spans and the text between
inline HTML tags. Tags and image descriptions contribute no text. For example,
`Using <kbd>Ctrl</kbd>+C` gives `using-ctrlc` before the prefix is added.
Two headings with the same slug get numeric suffixes, `-1`, `-2`, in
document order. Slugs are allocated over the whole document, so rendering a
part of it keeps the same IDs. Renaming a heading changes its slug, and can
change the suffixes of later headings with the same text.

## Options

`new HeadingPermalinkExtension(?HeadingPermalinkPolicy $policy = null)` takes
a policy:

- `minLevel`, `maxLevel` (`int`, defaults `1` and `6`): the heading levels
  that get an anchor;
- `position` (`HeadingPermalinkPosition`, default `Before`): `Before` or
  `After` the heading text, or `None` to render no anchor;
- `idPrefix` (`string`, default `'content'`): prefix of the anchor `id`;
- `fragmentPrefix` (`string`, default `'content'`): prefix of the `href`
  fragment;
- `applyIdToHeading` (`bool`, default `false`): moves the `id` to the heading
  element;
- `headingClass` (`string`, default `''`): class added to the heading;
- `htmlClass` (`string`, default `'heading-permalink'`): class of the anchor;
- `title` (`string`, default `'Permalink'`): `title` of the anchor;
- `symbol` (`string`, default `'¶'`): text of the anchor;
- `ariaHidden` (`bool`, default `true`): adds `aria-hidden="true"`.

```php
use Alto\Markdown\Extension\HeadingPermalink\HeadingPermalinkExtension;
use Alto\Markdown\Extension\HeadingPermalink\HeadingPermalinkPolicy;
use Alto\Markdown\Extension\HeadingPermalink\HeadingPermalinkPosition;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new HeadingPermalinkExtension(new HeadingPermalinkPolicy(
    minLevel: 2,
    maxLevel: 4,
    position: HeadingPermalinkPosition::After,
    idPrefix: 'heading',
    applyIdToHeading: true,
    headingClass: 'anchored',
    fragmentPrefix: 'heading',
    htmlClass: 'permalink',
    title: 'Link to this section',
    symbol: '#',
    ariaHidden: false,
)));

echo $markdown->toHtml("# Guide\n\n## Install\n");
```

```html
<h1>Guide</h1>
<h2 id="heading-install" class="anchored">Install<a href="#heading-install" class="permalink" title="Link to this section">#</a></h2>
```

## With a table of contents

The [Table of contents](table-of-contents.md) writes its own unprefixed `id`
on each heading. To make the permalinks point at those IDs, set an
empty `fragmentPrefix` and keep an `idPrefix`, so each ID stays unique:

```php
use Alto\Markdown\Extension\HeadingPermalink\HeadingPermalinkExtension;
use Alto\Markdown\Extension\HeadingPermalink\HeadingPermalinkPolicy;
use Alto\Markdown\Extension\TableOfContents\TableOfContentsExtension;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(
    new TableOfContentsExtension(),
    new HeadingPermalinkExtension(new HeadingPermalinkPolicy(idPrefix: 'permalink', fragmentPrefix: '')),
);

echo $markdown->toHtml("@toc {min: 2}\n\n## Intro\n");
```

```html
<nav class="table-of-contents" id="toc">
<ul>
<li><a href="#intro">Intro</a></li>
</ul>
</nav>
<h2 id="intro"><a id="permalink-intro" href="#intro" class="heading-permalink" aria-hidden="true" title="Permalink">¶</a>Intro</h2>
```

[Heading levels](heading-levels.md) change the level that `minLevel` and
`maxLevel` filter on.

## Heading range

A level outside 1 to 6, or a `minLevel` above `maxLevel`, throws
`InvalidExtensionException`, from `Alto\Markdown\Exception`, when you create
the policy.

## Security

Classes, titles, symbols, IDs, and fragments are escaped, and the generated
links follow the active HTML policy. The source Markdown keeps its headings
as written.

Next, [Link rewriting](link-rewriting.md) changes destinations at render time.
