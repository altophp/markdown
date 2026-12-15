# Profiles

A profile defines which Markdown syntax Alto recognizes. Select it when you
create a factory, then reuse that factory for conversion, documents, builders,
and fragments.

## Compare profiles

| | [CommonMark](commonmark.md) | [GFM](gfm.md) | [GitHub](github.md) |
| --- | --- | --- | --- |
| Specification | CommonMark 0.31.2 | GFM 0.29 | GFM 0.29 |
| Core syntax | Yes | Yes | Yes |
| Tables | No | Yes | Yes |
| Task lists | No | Yes | Yes |
| Strikethrough | No | Yes | Yes |
| Extended autolinks | No | Yes | Yes |
| Raw HTML tag filter | No | Yes | Yes |
| Front matter | No | Metadata only | Any block |
| Alerts | No | No | Yes |
| Choose it for | Portable Markdown | Comments and user content | Repository files |

Syntax a profile does not read stays text: a pipe table is a paragraph under
`commonmark`, an alert is a block quote under `gfm`. Each profile has its own
factory:

```php
use Alto\Markdown\Markdown;

$commonmark = Markdown::commonmark();
$gfm = Markdown::gfm();
$github = Markdown::github();
```

Prefer the narrowest profile that matches the destination. The document keeps
that profile while it is queried, edited, and rendered.

## See what the profile changes

The same table source is a paragraph under CommonMark and a table under GFM:

```php
use Alto\Markdown\Markdown;

$source = "| Name | Value |\n| --- | --- |\n| Alto | Fast |\n";

$portableHtml = Markdown::commonmark()->toHtml($source);
$gfmHtml = Markdown::gfm()->toHtml($source);
```

Ask a compiled profile whether it supports a feature when application behavior
depends on it:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Profile\Feature;

$profile = Markdown::github()->profile();

$tables = $profile->supports(Feature::Tables);
$alerts = $profile->supports(Feature::GitHubAlerts);
$frontMatter = $profile->supports(Feature::FrontMatter);
```

Feature queries describe the factory. The parser itself uses compiled dispatch
tables rather than checking extensions for every line.

## Front matter

The `gfm` and `github` profiles read a metadata block at the start of the
document, each with its own rule. [Front matter](front-matter.md) covers both,
with reading and decoding.
