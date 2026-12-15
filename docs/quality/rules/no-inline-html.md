<!-- Generated from the rule registry. Do not edit. -->

# no-inline-html

Markdown lint rule: disallow raw HTML elements.

Raw HTML ties the document to an HTML renderer: other outputs drop it or show it as text, and many sites strip it. The rule reports each opening tag, in inline HTML and in HTML blocks, whose element is not in `allowed-elements`, as markdownlint MD033. Comments and closing tags are never reported. The default list accepts the elements Markdown has no syntax for and that GitHub renders.

## Example

{.rule-example}
- Reported

  ```markdown
  Press <b>Save</b>.
  ```

  - `1:7` HTML element &lt;b&gt; is not allowed.

- Accepted

  ```markdown
  Press **Save**.
  ```

## Lint

`lint()` returns a `LintReport`, and `toArray()` gives each problem its line and
column:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

$source = <<<'MD'
Press <b>Save</b>.
MD . "\n";

$config = LintConfig::none()->withRule('no-inline-html');
$report = Markdown::gfm()->fromString($source)->lint($config);

foreach ($report->toArray()['problems'] as $problem) {
    echo $problem['line'].':'.$problem['column'].' '.$problem['message']."\n";
}
```

The output is:

```text
1:7 HTML element <b> is not allowed.
```

## Options

### `allowed-elements`

Type `array`, default `["picture","source","img","br","details","summary","kbd","sup","sub"]`.

Element names accepted, without case.

## Configuration

The PHP example above enables the rule. The same configuration in
`alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli), reads:

```yaml
rules:
  no-inline-html: true
```
