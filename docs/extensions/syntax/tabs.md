# Tabs

`TabsExtension` groups Markdown content into named panels, each parsed and
rendered like the rest of the document:

```php
use Alto\Markdown\Extension\Tabs\TabsExtension;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new TabsExtension());

echo $markdown->toHtml(<<<'MD'
@tabs
@tab PHP
Use Composer.
@tab CLI
Run the command.
@endtabs
MD);
```

```html preview
<div class="markdown-tabs" id="markdown-tabs-1">
<div class="markdown-tabs-list">
<a class="markdown-tabs-tab is-active" id="markdown-tabs-1-tab-1" href="#markdown-tabs-1-panel-1" aria-controls="markdown-tabs-1-panel-1">PHP</a>
<a class="markdown-tabs-tab" id="markdown-tabs-1-tab-2" href="#markdown-tabs-1-panel-2" aria-controls="markdown-tabs-1-panel-2">CLI</a>
</div>
<div class="markdown-tabs-panels">
<div class="markdown-tabs-panel is-active" id="markdown-tabs-1-panel-1" aria-labelledby="markdown-tabs-1-tab-1">
<p>Use Composer.</p>
</div>
<div class="markdown-tabs-panel" id="markdown-tabs-1-panel-2" aria-labelledby="markdown-tabs-1-tab-2">
<p>Run the command.</p>
</div>
</div>
</div>
```

## Syntax

`@tabs` opens a group, each `@tab Title` starts a panel, and `@endtabs`
closes the group; a group left open closes at the end of the document. A
title may be quoted, as in `@tab "Linux & macOS"`, and holds up to 256 bytes.

### Nested groups

A nested group uses one more `@` per level: `@@tabs`, `@@tab`, and
`@@endtabs`, up to 32 levels.

## Output

The extension writes fixed class names, and your stylesheet and script own
the look and the switching:

- `markdown-tabs` on the group, with an `id` numbered in document order;
- `markdown-tabs-list` and `markdown-tabs-tab` for the tab links;
- `markdown-tabs-panels` and `markdown-tabs-panel` for the content;
- `is-active` on the first tab and the first panel.

Each tab links to its panel with `href` and `aria-controls`, and each panel
points back with `aria-labelledby`. `new TabsExtension()` is the whole
configuration.

## Limits

A title holds 1 to 256 bytes. When the first `@tab` of a group has an empty
title or a longer one, the group stays as written: `@tabs` and the lines after
it render as paragraphs, and every panel reaches the output:

```php
use Alto\Markdown\Extension\Tabs\TabsExtension;
use Alto\Markdown\Markdown;

echo Markdown::github()->with(new TabsExtension())->toHtml(<<<'MD'
@tabs
@tab
Run Composer.
@endtabs
MD);
```

```html
<p>@tabs</p>
<p>@tab
Run Composer.
@endtabs</p>
```

A later `@tab` line with an invalid title stays text in the panel before it.

## Security

Tab titles are escaped as text, and panel content follows the active HTML
policy. The extension reads only the document.

Next, [Rendering](../rendering.md) extensions shape the generated HTML.
