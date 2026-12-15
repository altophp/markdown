# ALTO Markdown

ALTO Markdown converts Markdown to safe HTML and keeps a source-backed
document model when an application needs to inspect, lint, or edit content.

```php
use Alto\Markdown\Markdown;

echo Markdown::github()->toHtml("# Hello\n\nWelcome.\n");
```

```html
<h1>Hello</h1>
<p>Welcome.</p>
```

Convert directly when you need one result. Open a document when later work
depends on its structure. By default, raw HTML is escaped and unsafe URL
schemes are filtered. The core runs without runtime Composer dependencies,
and extensions run as trusted application code.

## Documentation

- [Installation](installation.md): install the package and verify the runtime.
- [Getting started](getting-started.md): open, edit, save, and render one file.

## Markdown

- [Language](language.md): the Markdown dialects a profile reads.
- [Documents](documents.md): query, measure, and inspect parsed content.
- [Editing](editing.md): build, change, rearrange, and save content.
- [Conversion](conversion.md): produce HTML or Markdown.
- [Security](security.md): define input, HTML, and resource boundaries.
- [Performance](performance.md): choose the cheapest processing path.
- [Errors](errors.md): catch recoverable failures.

## Markdown QA

- [Linting](quality/linting.md): report content and policy problems.
  - [Rules](quality/rules.md): every rule, by category.
  - [Fixing](quality/fixing.md): apply the safe fixes of enabled rules.
- [Formatting](quality/formatting.md): normalize selected Markdown style.

## Markdown Extended

- [Extensions](extensions.md): choose bundled capabilities or create one.
- [Syntax](extensions/syntax.md): add authoring syntax.
- [Rendering](extensions/rendering.md): control document and HTML output.
- [Resources](extensions/resources.md): resolve imported, included, and embedded content.
