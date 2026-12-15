# Content slicer

`ContentSlicerExtension` wraps each heading section of the document in a
`<section>` element, and keeps the Markdown source as written:

```php
use Alto\Markdown\Extension\ContentSlicer\ContentSlicerExtension;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new ContentSlicerExtension());

echo $markdown->toHtml(<<<'MD'
# Guide

Intro.

## Install

Run Composer.

### Requirements

PHP 8.4.

## Usage

Call it.
MD);
```

```html
<h1>Guide</h1>
<p>Intro.</p>
<section>
<h2>Install</h2>
<p>Run Composer.</p>
<section>
<h3>Requirements</h3>
<p>PHP 8.4.</p>
</section>
</section>
<section>
<h2>Usage</h2>
<p>Call it.</p>
</section>
```

## How sections form

A section opens at a root-level heading of level `minLevel` or deeper, and
closes before the next heading of the same or a higher level. A deeper
heading opens a nested section. Headings inside block quotes and lists open
no section and keep their plain HTML.

## Options

`new ContentSlicerExtension(int $minLevel = 2)`: the first heading level that
opens a section, from 1 to 6. A value out of range throws
`InvalidExtensionException`, from `Alto\Markdown\Exception`.

## With other features

`HtmlPolicy::curated()` removes `<section>` from its allowed elements, so
under that policy the sections unwrap and their content stays.

## Security

Without syntax or resource access of its own, the extension wraps rendered
blocks, and the active HTML policy controls the final fragment.

Next, [Default attributes](default-attributes.md) add your attributes to
native elements.
