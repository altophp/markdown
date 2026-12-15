<!-- Generated from the rule registry. Do not edit. -->

# require-image-alt

Markdown lint rule: require images to have alternative text.

Screen readers announce the alternative text of an image. An image without one is either skipped or read as its file name. With `html`, an &lt;img&gt; element of inline HTML or of an HTML block needs a non-empty alt attribute too, unless it has aria-hidden="true", as markdownlint MD045.

## Example

{.rule-example}
- Reported

  ```markdown
  ![](logo.png)
  ```

  - `1:1` Image must have alternative text.

- Accepted

  ```markdown
  ![Project logo](logo.png)
  ```

## Lint

`lint()` returns a `LintReport`, and `toArray()` gives each problem its line and
column:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
![](logo.png)
MD . "\n";

$config = LintConfig::none()->withRule('require-image-alt');
$report = Markdown::gfm()->fromString($source)->lint($config);

foreach ($report->toArray()['problems'] as $problem) {
    echo $problem['line'].':'.$problem['column'].' '.$problem['message']."\n";
}
```

The output is:

```text
1:1 Image must have alternative text.
```

## Options

### `html`

Type `bool`, default `true`.

Also check &lt;img&gt; elements in inline HTML and HTML blocks.

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  require-image-alt: true
```
