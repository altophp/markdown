# Fixing

`fix()` applies only the safe corrections attached to enabled lint rules. It
does not guess missing content or author intent.

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$config = new LintConfig(
    enabledRules: ['no-bare-urls', 'final-newline'],
);

$document = Markdown::github()->fromString(
    "# Guide\n\nVisit https://example.com",
);
$document->fix($config);

$markdown = $document->toMarkdown();
```

The result wraps the bare URL and adds the final newline:

```markdown
# Guide

Visit <https://example.com>
```

Built-in fixes cover bare URLs, unused and duplicate top-level reference
definitions, code-fence info spacing, trailing spaces and hard breaks, final
newlines, missing code languages when a default is configured, conversion of
top-level indented code to fenced code, bullet markers, ordered list
numbering, extra blank lines, blank lines around blocks, trailing heading
punctuation, unclosed top-level code fences, short table rows, and front
matter keys repeated with the same value. Each fix keeps the rendered output,
or repairs it as the rule intends.

Report-only rules leave decisions to the caller. For example, Alto does not
invent missing table cells or choose where an unclosed fence should end.

Fixes are byte insertions, replacements, or deletions. Alto validates their
ranges and rejects overlapping changes before updating the document journal.
Preview the result with `diff()` before saving a file. See [Editing](../documents/editing.md)
for conflict-safe persistence.
