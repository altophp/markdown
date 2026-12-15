# Description lists

`DescriptionListExtension` lets authors write terms and their descriptions,
rendered as semantic `<dl>`, `<dt>`, and `<dd>` elements:

```php
use Alto\Markdown\Extension\DescriptionList\DescriptionListExtension;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new DescriptionListExtension());

echo $markdown->toHtml(<<<'MD'
Composer
: Installs PHP packages.

APCu
: Caches data in memory.
MD);
```

```html preview
<dl>
<dt>Composer</dt>
<dd>Installs PHP packages.</dd>
<dt>APCu</dt>
<dd>Caches data in memory.</dd>
</dl>
```

## Syntax

A term is a line of inline Markdown. Each description starts on the next line
with `:` and a space. Adjacent terms and descriptions share one list.

### Several terms and descriptions

```markdown
Term A
Term B
: One
: Two
```

```html preview
<dl>
<dt>Term A</dt>
<dt>Term B</dt>
<dd>One</dd>
<dd>Two</dd>
</dl>
```

### Nested blocks

Indent blocks under a description to nest them:

```markdown
Term
: First paragraph

  - one
  - two
```

```html preview
<dl>
<dt>Term</dt>
<dd>
<p>First paragraph</p>
<ul>
<li>one</li>
<li>two</li>
</ul>
</dd>
</dl>
```

## Limits

A `:` line without a preceding term, or without a space after the colon,
stays an ordinary paragraph.

## Security

Terms and descriptions use the normal Markdown renderers, and their content
follows the active HTML policy. The extension reads only the document.

Next, [Footnotes](footnotes.md) connect references to endnotes.
