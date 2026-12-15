# Source

`SourceExtension` shows a file read through your resolver, with its path and,
on request, a title, line numbers, and highlighted lines:

```php
use Alto\Markdown\Extension\Source\SourceExtension;
use Alto\Markdown\Markdown;
use Alto\Markdown\Resource\FilesystemResourceResolver;

$root = sys_get_temp_dir().'/source-'.bin2hex(random_bytes(4));
mkdir($root.'/src', 0o777, true);
file_put_contents($root.'/src/App.php', "<?php\n\nfinal class App\n{\n    public const VERSION = '1.0';\n}\n");

$markdown = Markdown::github()->with(new SourceExtension(
    new FilesystemResourceResolver(root: $root, allowedExtensions: ['php'], maxBytes: 100_000),
));

echo $markdown->toHtml("@source \"src/App.php\" {title: \"Application\", lines: 3-6, numbers: true, highlight: 5}\n");
```

```html
<div class="source-block">
<div class="source-title">Application</div>
<div class="source-path">src/App.php</div>
<pre><code class="language-php"><span class="line"><span class="line-number" data-line="3" aria-hidden="true">3</span>final class App</span>
<span class="line"><span class="line-number" data-line="4" aria-hidden="true">4</span>{</span>
<span class="line highlighted"><span class="line-number" data-line="5" aria-hidden="true">5</span>    public const VERSION = &apos;1.0&apos;;</span>
<span class="line"><span class="line-number" data-line="6" aria-hidden="true">6</span>}</span></code></pre>
</div>
```

## Syntax

`@source "reference"` starts at column zero, outside an open paragraph, and
may end with options in braces. The output uses fixed classes for your
stylesheet: `source-block`, `source-title`, `source-path`, `line`,
`line-number`, and `highlighted`.

## Options

- `lines` (default: all lines): one 1-based line or an inclusive range, such
  as `3-6`, up to 1,000,000;
- `lang` (default: detected from the file extension): the `language-*` class,
  up to 64 bytes;
- `title` (default: none): a visible title, double-quoted, up to 256 bytes;
- `numbers` (`true` or `false`, default `false`): the original line number on
  every line;
- `highlight` (default: none): line numbers or ranges, such as `2, 5-7`, up
  to 64 ranges.

Line numbers and highlights refer to the original file, also when `lines`
selects a part of it.

## Limits and failures

- A directive with invalid options, such as an unquoted title, stays as
  literal text and reads nothing.
- The file is read once, while the document is parsed. `toMarkdown()` keeps
  the `@source` line.
- A rejected reference throws, as
  [When a resource is rejected](../resources.md#when-a-resource-is-rejected)
  describes.

## Security

File bytes, paths, and titles are escaped before rendering. The resolver
decides which files exist.

Next, [Security](../../security.md) covers the boundaries of resource access.
