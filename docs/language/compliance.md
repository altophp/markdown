# Compliance

The Markdown profile determines which syntax ALTO recognizes. The HTML
policy controls how it renders raw HTML and links.

## Specification results

### CommonMark

The `commonmark` profile passes all 652 examples of
[CommonMark 0.31.2](https://spec.commonmark.org/0.31.2/).

### GitHub Flavored Markdown

The `gfm` profile matches 669 of the 672 examples in
[GFM 0.29](https://github.github.com/gfm/). In examples 616, 619, and 620,
the CommonMark rules leave a bare URL as text. ALTO follows the GFM
autolink extension and turns the URL into a link.

### GitHub

The [GitHub profile](github.md) adds alerts and front matter to GFM.
Neither specification covers these features.

## HTML policy

The specification examples use `HtmlPolicy::spec()`, which passes raw HTML
through unchanged. ALTO defaults to `HtmlPolicy::safe()`, so your output
can differ for the same Markdown. [Policies](../security/policies.md)
compares the two.

## What the guarantees cover

With the same profile, parsing normalized Markdown produces an equivalent
document. A source edit rewrites only the bytes it targets. Switching
profiles can change how the document reads. For example, a GitHub alert
becomes an ordinary block quote under CommonMark.

The scores cover only the syntax in each specification. They exclude
optional extensions such as footnotes and tabs, as well as rendering
options such as heading sections.

Continue with [Documents](../documents.md).
