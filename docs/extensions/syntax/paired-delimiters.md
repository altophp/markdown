# Paired delimiters

`PairedDelimiterExtension` turns text between two delimiters you choose into
one safe inline HTML element, such as `++inserted++` into `<ins>`:

```php
use Alto\Markdown\Extension\PairedDelimiter\PairedDelimiterExtension;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(
    new PairedDelimiterExtension(name: 'inserted', opening: '++', closing: '++', element: 'ins'),
    new PairedDelimiterExtension(name: 'keyboard', opening: '%%', closing: '%%', element: 'kbd'),
);

echo $markdown->toHtml("Keep ++this & **literal**++ text, then press %%Ctrl%%.\n");
```

```html
<p>Keep <ins>this &amp; **literal**</ins> text, then press <kbd>Ctrl</kbd>.</p>
```

Each pair is one extension instance, registered under its `name`.

## Syntax

The opening and closing delimiters sit on the same line. The content is plain
text: Markdown inside it stays as written, and HTML-sensitive characters are
escaped. `toMarkdown()` keeps the original delimiters.

## Options

`new PairedDelimiterExtension()` takes:

- `name` (`string`): a unique name of lowercase letters, digits, and hyphens,
  starting with a letter;
- `opening` (`string`): from 1 to 16 bytes, without whitespace or control
  bytes;
- `closing` (`string`): the same rules;
- `element` (`string`, default `'span'`): one of `abbr`, `b`, `cite`, `code`,
  `del`, `dfn`, `em`, `i`, `ins`, `kbd`, `mark`, `q`, `s`, `samp`, `small`,
  `span`, `strike`, `strong`, `sub`, `sup`, `tt`, and `var`.

## Limits and failures

- An unclosed pair, an escaped opening delimiter, and a pair split across
  lines stay as literal text.
- Content made only of spaces renders as an empty-looking element:
  `++ ++` gives `<ins> </ins>`. Keep a non-space character inside each pair.
- An invalid name, a delimiter with whitespace, or another element throws
  `InvalidExtensionException`, from `Alto\Markdown\Exception`, when you create
  the extension.
- A delimiter that starts with a byte the profile reserves, such as `*` or
  `[`, throws `InvalidExtensionException` when `with()` compiles the profile.
  Two instances with the same `name` throw `DuplicateExtensionException`
  there too.

## Security

Only the listed inline elements are accepted, and the content is escaped as
text, so the extension output cannot carry HTML from authors.

Next, [Smart punctuation](smart-punctuation.md) typesets quotes, dashes, and
ellipses.
