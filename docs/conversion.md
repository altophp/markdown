# Conversion

Convert Markdown to HTML in one call, or write a document back as Markdown.

```php
use Alto\Markdown\Markdown;

echo Markdown::github()->toHtml("# Guide\n\nRead **carefully**.\n");
```

```html
<h1>Guide</h1>
<p>Read <strong>carefully</strong>.</p>
```

Call `toHtml()` on the factory when HTML is the only result. Open a document
first when the same parse also serves queries, edits, linting, or several
renders.

- [HTML](conversion/html.md): render documents and inline fragments under an HTML policy.
- [Markdown](conversion/markdown.md): keep the original source or produce normalized Markdown.
