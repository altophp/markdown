# Code block titles

`CodeBlockTitleExtension` reads a `title` from the info string of a fenced
code block and wraps the block in a figure with a visible caption:

````php
use Alto\Markdown\Extension\CodeBlockTitle\CodeBlockTitleExtension;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new CodeBlockTitleExtension());

echo $markdown->toHtml(<<<'MD'
```php title="src/App.php"
<?php echo 1;
```
MD);
````

```html preview
<figure class="code-block has-title" data-title="src/App.php">
<figcaption class="code-title">src/App.php</figcaption>
<pre><code class="language-php">&lt;?php echo 1;
</code></pre>
</figure>
```

## Syntax

Write `title="..."` after the language. The value may be quoted or unquoted.
`filename` works as an alias when no `title` is present; with both, `title`
wins.

## Options

`new CodeBlockTitleExtension(?CodeBlockTitlePolicy $policy = null)` takes a
policy:

- `figureClass` (`string`, default `'code-block has-title'`): classes of the
  figure;
- `captionClass` (`string`, default `'code-title'`): class of the caption;
- `includeDataTitle` (`bool`, default `true`): adds the title as `data-title`
  on the figure;
- `maxInfoBytes` (`int`, default `4096`): longest info string read;
- `maxTitleBytes` (`int`, default `512`): longest decoded title, at most
  `maxInfoBytes`.

````php
use Alto\Markdown\Extension\CodeBlockTitle\CodeBlockTitleExtension;
use Alto\Markdown\Extension\CodeBlockTitle\CodeBlockTitlePolicy;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(new CodeBlockTitleExtension(new CodeBlockTitlePolicy(
    figureClass: 'code-block',
    captionClass: 'code-block-title',
    includeDataTitle: false,
)));

echo $markdown->toHtml(<<<'MD'
```php filename=src/App.php
echo 1;
```
MD);
````

```html
<figure class="code-block">
<figcaption class="code-block-title">src/App.php</figcaption>
<pre><code class="language-php">echo 1;
</code></pre>
</figure>
```

## Limits and failures

- A missing, malformed, or oversized title keeps the plain `<pre><code>`
  output.
- An empty title, `title=""`, renders an empty caption. This is a known bug:
  leave the attribute out instead.
- A limit below 1, or `maxTitleBytes` above `maxInfoBytes`, throws
  `InvalidExtensionException`, from `Alto\Markdown\Exception`, when you create
  the policy.

## Security

The title and the code are escaped, and the limits bound the work on each
info string. The extension reads only the document.

Next, [Content slicer](content-slicer.md) wraps heading sections.
