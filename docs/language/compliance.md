# Compliance

Alto checks each profile against the official specification examples, and
keeps language compliance apart from safe rendering: the profile defines the
accepted syntax, and `HtmlPolicy` defines output safety.

## Specification results

### CommonMark

The `commonmark` profile passes all 652 examples of
[CommonMark 0.31.2](https://spec.commonmark.org/0.31.2/).

### GitHub Flavored Markdown

The `gfm` profile runs all 672 examples of
[GFM 0.29](https://github.github.com/gfm/). Three fail on purpose, examples
616, 619, and 620. The GFM specification copies the CommonMark autolink
section, where a bare URL stays text, then its own extension section links
the same URL. Alto follows the extension.

### GitHub

Both specifications leave GitHub alerts and front matter to the platform.
Dedicated
fixtures cover them, together with safe HTML and the parity between direct and
document rendering.

## Why the suites use `spec()`

The specifications expect raw HTML to pass through, so the conformance tests
render with `HtmlPolicy::spec()`. Your application renders with `safe()` by
default. [Policies](../security/policies.md) compares the two.

## Run the suites

The fixtures live in the repository and stay out of the Composer package.
Clone the repository, install its development dependencies, then run the
tests:

```bash
git clone https://github.com/altophp/markdown.git
cd markdown
composer install
composer test
```

`composer qa` adds Composer validation, style checks, static analysis, and a
check of the documentation snippets.

## What the guarantees cover

Alto verifies three properties:

- Conformance: HTML matches the specification examples of the profile.
- Semantic round-trip: normalized Markdown reparses to an equivalent model.
- Source preservation: a single edit rewrites only the bytes it targets.

Each guarantee applies to the selected profile. Under a narrower profile, a
GitHub alert is ordinary block quote content. Opt-in syntax such as
description lists, footnotes, tabs, attributes, includes, and embeds stays
outside the specification scores, and so does render-only output such as
heading sections. Each extension carries its own direct-render,
document-render, and source-preservation tests.

Continue with [Documents](../documents.md).
