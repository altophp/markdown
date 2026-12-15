# Fixing

`fix()` applies the corrections attached to the enabled lint rules and keeps
every other byte of the document.

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$document = Markdown::github()->fromString(
    "# Guide\n\nVisit https://example.com",
);

$document->fix(
    LintConfig::none()->withRule('no-bare-urls')->withRule('final-newline'),
);

echo $document->toMarkdown();
```

```markdown
# Guide

Visit <https://example.com>
```

The bare URL is now a link, and the file ends with a newline.

## Safe by design

A rule fixes a problem only when the right change is certain: the rendered
output stays the same, or is repaired as the rule intends. When the change is
a decision, such as where an unclosed fence should end, the rule reports the
problem and leaves the choice to you. The [rule reference](rules.md) marks
each rule that can fix.

Read `diff()` before saving a fixed file. [Save files](../editing/save.md)
covers conflicts.
