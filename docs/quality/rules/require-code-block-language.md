<!-- Generated from the rule registry. Do not edit. -->

# require-code-block-language

Markdown lint rule: require a language on fenced code blocks.

*fixable when configured*{.rule-fixable}

A fenced code block without a language gets no syntax highlighting. The fix writes the `default-language` option. Its default is null: the problem is reported without a fix, because writing a placeholder such as text would only silence the rule.

## Example

{.rule-example}
- Reported

  ````markdown
  ```
  echo 'Hello';
  ```
  ````

  - `1:1` Fenced code block must declare a language.

- Fixed with `default-language` set to `php`

  ````markdown
  ```php
  echo 'Hello';
  ```
  ````

## Fix

`fix()` applies the rule's fix and returns the document; `toMarkdown()`
writes it back:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;
use Alto\Markdown\Lint\Options\RequireCodeBlockLanguageOptions;

$source = <<<'MD'
```
echo 'Hello';
```
MD . "\n";

$config = LintConfig::none()->withRule(
    'require-code-block-language',
    options: new RequireCodeBlockLanguageOptions(defaultLanguage: 'php'),
);

echo Markdown::gfm()->fromString($source)->fix($config)->toMarkdown();
```

The output is:

````markdown
```php
echo 'Hello';
```
````

## Options

### `default-language`

Type `?string`, default `null`.

Language the fix writes on a fence without one. Null reports the problem without a fix.

## Configuration

Enable the rule with its options:

```php
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\Options\RequireCodeBlockLanguageOptions;

$config = LintConfig::none()->withRule(
    'require-code-block-language',
    options: new RequireCodeBlockLanguageOptions(defaultLanguage: 'php'),
);
```

In `alto-markdown.yaml`, the configuration file of the
[command-line tool](https://github.com/altophp/markdown-cli):

```yaml
rules:
  require-code-block-language:
    default-language: php
```
