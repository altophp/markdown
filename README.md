<h1 align="center">
  <a href="https://altophp.com/markdown">
    <img src=".github/alto-markdown.svg" alt="ALTO Markdown">
  </a>
</h1>

ALTO Markdown parses Markdown into a document model you can lint, format,
edit, and convert to HTML, preserving everything you don't touch.

For shell and CI workflows, use
[ALTO Markdown CLI](https://github.com/altophp/markdown-cli).

<p align="center">
  <img alt="PHP Version" src="https://img.shields.io/badge/PHP-8.4%2B-00B7FF?logoColor=00B7FF&amp;labelColor=050608">
  <img alt="CI" src="https://img.shields.io/github/actions/workflow/status/altophp/markdown/CI.yml?branch=main&amp;label=Tests&amp;labelColor=050608&amp;color=00B7FF">
  <a href="https://packagist.org/packages/alto/markdown"><img alt="Packagist" src="https://img.shields.io/packagist/v/alto/markdown?label=Packagist&amp;labelColor=050608&amp;color=00B7FF"></a>
  <img alt="License" src="https://img.shields.io/github/license/altophp/markdown?label=License&amp;labelColor=050608&amp;color=00B7FF">
  <a href="https://github.com/sponsors/smnandre"><img alt="GitHub Sponsors" src="https://img.shields.io/github/sponsors/smnandre?logo=githubsponsors&amp;logoColor=00B7FF&amp;label=%20Sponsor&amp;labelColor=050608&amp;color=00B7FF"></a>
</p>

Check for broken links, missing image alt text, and inconsistent headings with
[39 built-in lint rules](docs/quality/rules.md). Apply
[safe fixes](docs/quality/fixing.md) for issues like unclosed code fences and
unused link definitions.

The full guide set lives under [`docs/`](docs/index.md).

| Need | Start with |
| --- | --- |
| Convert a string to HTML | `Markdown::github()->toHtml($source)` |
| Convert inline Markdown without a wrapper | `Markdown::github()->toInlineHtml($source)` |
| Inspect or reuse a document | `Markdown::github()->fromString($source)` |
| Edit and save a file | `Markdown::github()->open($path)` |
| Generate Markdown | `Markdown::github()->builder()` |
| Add trusted syntax or analysis | `Markdown::github()->with($extension)` |

## Quick Start

```php
use Alto\Markdown\Markdown;

$markdown = "# Installation\n\nRun `composer install`.\n";
$html = Markdown::github()->toHtml($markdown);
```

The result is:

```html
<h1>Installation</h1>
<p>Run <code>composer install</code>.</p>
```

Direct conversion is the shortest and fastest path when HTML is the only
result you need. Output is safe by default: raw HTML is escaped and unsafe URL
schemes are filtered.

Use `toInlineHtml()` for a title, label, comment, or other fragment where block
syntax and a paragraph wrapper are unwanted:

```php
$label = Markdown::github()->toInlineHtml('Install **Alto**');
```

See [Installation](docs/installation.md), [HTML](docs/conversion/html.md),
[Profiles](docs/language/profiles.md), and [Security](docs/security.md) to choose the
right language and HTML policy.

## Installation

Install ALTO Markdown with Composer:

```bash
composer require alto/markdown
```

ALTO Markdown requires PHP 8.4 or later. `ext-dom` is optional and used only by the curated HTML
sanitizer.

## Open a document when you need more

A document keeps the parsed structure and the original source bytes. Query and
edit it without rewriting unrelated content:

```php
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(
    "# Guide\n\nRead the [documentation](https://example.com).\n\n"
    ."## Install\n\nOld instructions.\n",
);

$title = $document->title()?->text();
$linkCount = $document->links()->count();

$document->section('Install')->replaceBody("Run Composer.\n");

$markdown = $document->toMarkdown();
$html = $document->toHtml();
```

Use `open()` for a file. It adds atomic saving, unified diffs, formatting, and
safe lint fixes:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;
use Alto\Markdown\Operation\SaveOptions;

$file = Markdown::github()->open('README.md');
$config = LintConfig::recommended();

$report = $file->lint($config);
$file->fix($config);
$file->format();

if ($file->hasChanges()) {
    echo $file->diff()->toUnifiedString();
    $file->save(new SaveOptions(compareBeforeWrite: true));
}
```

Lint ranges use byte offsets in the source checked by the report. When
`fix()` or `format()` changes the source, fetch node handles again for the
updated document. `toMarkdown()` preserves unchanged bytes, line endings,
and a UTF-8 BOM. ALTO rejects edits it cannot apply safely.

The documentation covers this in more depth: [Queries](docs/documents/queries.md)
and [Statistics](docs/documents/statistics.md) to inspect structure and metrics;
[Editing](docs/editing.md) to change sections and rearrange top-level
blocks with minimal diffs; and [Linting](docs/quality/linting.md),
[Fixing](docs/quality/fixing.md), and [Formatting](docs/quality/formatting.md)
to enforce content and style policies.

## Extend

Trusted extensions add custom blocks, leaf inlines, native and link-aware HTML
decoration, document render projections, lint, formatting, metrics,
heading-level projection, permalinks, and generated tables of contents through
compiled contracts. Read [Extensions](docs/extensions.md) for the extension
contracts.

## Documentation

- [Installation](docs/installation.md): install the package and verify the runtime.
- [Getting started](docs/getting-started.md): render and inspect a document.
- [Conversion](docs/conversion.md): produce HTML or Markdown output.
- [Documents](docs/documents.md): query, measure, and edit source-backed content.
- [Quality](docs/quality.md): lint, fix, and format Markdown.
- [Extensions](docs/extensions.md): choose bundled capabilities or create one.
- [Syntax](docs/extensions/syntax.md): add authoring syntax.
- [Rendering](docs/extensions/rendering.md): control document and HTML output.
- [Resources](docs/extensions/resources.md): resolve imported, included, and embedded content.
- [Security](docs/security.md): define HTML, input, and resource boundaries.
- [Performance](docs/performance.md): choose the cheapest processing path.
- [Compliance](docs/language/compliance.md): review supported Markdown specifications.
- [Documentation index](docs/index.md): browse every guide.

## Contributing

Contributions of all kinds are welcome. Visit the
[project on GitHub](https://github.com/altophp/markdown) to
[report a bug](https://github.com/altophp/markdown/issues/new),
[suggest a feature](https://github.com/altophp/markdown/issues/new), or
[open a pull request](https://github.com/altophp/markdown/pulls).

To run the specification examples, clone the repository and run
`composer install` followed by `composer test` from its root.
Before submitting code, run the full checks.

```bash
composer qa
```

Changes to public behavior should include tests and documentation.

Run `composer coverage` separately to enforce the 99% line-coverage floor.

## Support

ALTO Markdown is open source and independently maintained by
[Simon André](https://smnandre.dev). If it is useful to your work, you can
support its continued development through
[GitHub Sponsors](https://github.com/sponsors/smnandre).

Sharing the package or
[starring it on GitHub](https://github.com/altophp/markdown) also helps.

## License

ALTO Markdown is released by [ALTO PHP](https://altophp.com) under the
[MIT License](LICENSE).
