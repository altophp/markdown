# Smart punctuation

`SmartPunctuationExtension` replaces straight quotes, apostrophes, dash runs,
and three-dot ellipses with typographic characters in the HTML output, and
keeps the Markdown source as written:

```php
use Alto\Markdown\Extension\SmartPunctuation\SmartPunctuationExtension;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new SmartPunctuationExtension());

echo $markdown->toHtml("\"Hello,\" she said... It's ready -- really --- now.\n");
```

```html preview
<p>“Hello,” she said… It’s ready – really — now.</p>
```

## Replacements

- `"` and `'` become opening or closing quotes, chosen from the surrounding
  characters.
- An apostrophe inside a word becomes the single-quote closer.
- `...` becomes `…`.
- `--` becomes an en dash (U+2013) and `---` an em dash (U+2014). Longer runs
  split into em and en dashes, the same way each time: `----` gives two en
  dashes.

Replacements apply inside emphasis, links, and GFM table cells. Code spans,
escaped punctuation, and raw HTML keep their characters; the active HTML
policy still decides what happens to that HTML.

Normalized `toMarkdown()` escapes `.`, `-`, and quotes only where the extension
would replace them, so a sentence keeps its plain final period:

```php
use Alto\Markdown\Extension\SmartPunctuation\SmartPunctuationExtension;
use Alto\Markdown\Markdown;
use Alto\Markdown\Render\RenderOptions;

$document = Markdown::github()->with(new SmartPunctuationExtension())
    ->fromString("Wait\\... it is ready -- now.\n");

echo $document->toMarkdown(new RenderOptions());
```

```markdown
Wait\... it is ready -- now.
```

## Options

`new SmartPunctuationExtension(?SmartPunctuationPolicy $policy = null)` takes a
policy that replaces the four quote characters:

- `doubleQuoteOpener` (`string`, default `“`);
- `doubleQuoteCloser` (`string`, default `”`);
- `singleQuoteOpener` (`string`, default `‘`);
- `singleQuoteCloser` (`string`, default `’`).

The single-quote closer also writes apostrophes, so keep it an apostrophe-like
character. For French quotes, change only the double quotes:

```php
use Alto\Markdown\Extension\SmartPunctuation\SmartPunctuationExtension;
use Alto\Markdown\Extension\SmartPunctuation\SmartPunctuationPolicy;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new SmartPunctuationExtension(
    new SmartPunctuationPolicy(doubleQuoteOpener: '« ', doubleQuoteCloser: ' »'),
));

echo $markdown->toHtml("\"Bonjour,\" dit-elle. It's 'fine'.\n");
```

```html preview
<p>« Bonjour, » dit-elle. It’s ‘fine’.</p>
```

The ellipsis and dash replacements are fixed.

## Replacement strings

An empty or invalid UTF-8 replacement throws `InvalidExtensionException`,
from `Alto\Markdown\Exception`, when you create the policy.

## Security

Every replacement is emitted as text, and the extension reads only the
document.

Next, [Tabs](tabs.md) group content into panels.
