# Footnotes

`FootnoteExtension` lets authors write `[^label]` references and their
definitions, collected into an accessible footnote section at the end of the
document:

```php
use Alto\Markdown\Extension\Footnote\FootnoteExtension;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new FootnoteExtension());

echo $markdown->toHtml(<<<'MD'
Text[^note].

[^note]: Footnote with **strong**.
MD);
```

```html preview
<p>Text<sup id="fnref-1"><a href="#fn-1" role="doc-noteref">1</a></sup>.</p>
<div class="footnotes" role="doc-endnotes">
<hr />
<ol>
<li id="fn-1" role="doc-endnote">
<p>Footnote with <strong>strong</strong>. <a href="#fnref-1" role="doc-backlink">↩</a></p>
</li>
</ol>
</div>
```

## Syntax

A reference is `[^label]` in text. A definition is `[^label]: text` at the
start of a line, anywhere in the document, and indented blocks below it
belong to the footnote.

### Numbering and repeated references

The order of references sets the numbers, whatever the order of definitions.
A repeated reference shares its footnote and gets its own return link:

```markdown
Alto[^a] parses[^b], twice[^a].

[^b]: Second.
[^a]: First.
[^unused]: Never.
```

```html
<p>Alto<sup id="fnref-1"><a href="#fn-1" role="doc-noteref">1</a></sup> parses<sup id="fnref-2"><a href="#fn-2" role="doc-noteref">2</a></sup>, twice<sup id="fnref-1-2"><a href="#fn-1" role="doc-noteref">1</a></sup>.</p>
<div class="footnotes" role="doc-endnotes">
<hr />
<ol>
<li id="fn-1" role="doc-endnote">
<p>First. <a href="#fnref-1" role="doc-backlink">↩</a> <a href="#fnref-1-2" role="doc-backlink">↩</a></p>
</li>
<li id="fn-2" role="doc-endnote">
<p>Second. <a href="#fnref-2" role="doc-backlink">↩</a></p>
</li>
</ol>
</div>
```

Only referenced definitions render, so the list holds `First.` and
`Second.`

## Limits

A reference to a missing definition, an escaped marker, a marker inside a code
span, and an invalid label stay as literal text.

## Security

Footnote content uses the normal Markdown renderers and follows the active
HTML policy. The extension owns the generated IDs, links, and ARIA roles, and
reads only the document.

Next, [Highlight](highlight.md) marks text with `==`.
