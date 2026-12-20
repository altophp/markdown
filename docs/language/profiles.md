# Profiles

Markdown began as an informal syntax; CommonMark specifies it precisely.
GitHub Flavored Markdown extends CommonMark with tables, task lists,
strikethrough, and bare links, and GitHub adds alerts and front matter on top.
Alto reads all three dialects.

In Alto, a factory reads a profile: one dialect, plus the extensions you add
with `with()`. Syntax outside the profile stays plain text, so choose the
narrowest dialect your authors and readers expect.

```php
use Alto\Markdown\Extension\Footnote\FootnoteExtension;
use Alto\Markdown\Markdown;

echo Markdown::gfm()->profile()->name()."\n";
echo Markdown::github()->with(new FootnoteExtension())->profile()->name()."\n";
```

```text
gfm
github+footnote
```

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

Prefer the narrowest profile that matches the destination:

- `commonmark` for content another CommonMark parser reads later: feeds,
  exports, comments.
- `gfm` when authors expect tables and task lists.
- `github` for README files, changelogs, and documentation in a repository.

## See what the profile changes

Syntax outside a profile stays text. The same table source is a paragraph
under CommonMark and a table under GFM:

```php
use Alto\Markdown\Markdown;

$source = "| Name | Value |\n| --- | --- |\n| Alto | Fast |\n";

echo Markdown::commonmark()->toHtml($source);
echo Markdown::gfm()->toHtml($source);
```

```html
<p>| Name | Value |
| --- | --- |
| Alto | Fast |</p>
<table>
<thead>
<tr>
<th>Name</th>
<th>Value</th>
</tr>
</thead>
<tbody>
<tr>
<td>Alto</td>
<td>Fast</td>
</tr>
</tbody>
</table>
```

A document keeps the profile of its factory while you query, edit, and render
it.

## Check a feature

`profile()` returns the factory's `Profile`. Its `supports()` method takes a
`Feature` case and returns a `bool`:

```php
use Alto\Markdown\Markdown;
use Alto\Markdown\Profile\Feature;

$profile = Markdown::gfm()->profile();

var_dump($profile->supports(Feature::Tables));
var_dump($profile->supports(Feature::GitHubAlerts));
```

```text
bool(true)
bool(false)
```

`Alto\Markdown\Profile\Feature` has eight cases: `CommonMark`, `Tables`,
`TaskLists`, `Strikethrough`, `ExtendedAutolinks`, `TagFilter`,
`GitHubAlerts`, and `FrontMatter`. Use them when application behavior depends
on the syntax, for example to show a table button in an editor only when the
profile reads tables.

## Front matter

The `gfm` and `github` profiles read a metadata block at the start of the
document, each with its own rule. [Front matter](front-matter.md) covers both
rules, with reading and decoding.

Continue with [CommonMark](commonmark.md).
