# Custom rules

An extension adds its own lint rules, which run beside the built-in ones under
an id that carries the extension name, such as `acme:product-name`.

## Write a rule

A rule implements `LintRule`: `check(LintContext $context): iterable` yields
one `LintDiagnostic` per problem. This one reports `Github` in paragraphs and
attaches a fix that writes `GitHub`. The extension registers it through
`LintExtensionInterface`, and the config enables it by its qualified id:

```php
use Alto\Markdown\Extension\Lint\LintContext;
use Alto\Markdown\Extension\Lint\LintDiagnostic;
use Alto\Markdown\Extension\Lint\LintFix;
use Alto\Markdown\Extension\Lint\LintRule;
use Alto\Markdown\Extension\Lint\LintRuleDefinition;
use Alto\Markdown\Extension\LintExtensionInterface;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Lint\LintSeverity;
use Alto\Markdown\Markdown;
use Alto\Markdown\Source\SourceRange;

final readonly class ProductNameRule implements LintRule
{
    public function check(LintContext $context): iterable
    {
        foreach ($context->blocks() as $block) {
            if ('paragraph' !== $block->kind) {
                continue;
            }

            $text = $context->slice($block->range);
            $offset = 0;

            while (false !== $position = strpos($text, 'Github', $offset)) {
                $start = $block->range->startOffset + $position;
                $range = new SourceRange($start, $start + 6);

                yield new LintDiagnostic(
                    'Write "GitHub" with a capital H.',
                    $range,
                    LintFix::replace($range, 'GitHub', 'Capitalize GitHub.'),
                );

                $offset = $position + 6;
            }
        }
    }
}

final readonly class AcmeLint implements LintExtensionInterface
{
    public function name(): string
    {
        return 'acme';
    }

    public function lintRules(): iterable
    {
        yield new LintRuleDefinition(
            name: 'product-name',
            summary: 'Write product names with their official case.',
            factory: static fn (): LintRule => new ProductNameRule(),
            defaultSeverity: LintSeverity::Warning,
            fixable: true,
        );
    }
}

$document = Markdown::github()
    ->with(new AcmeLint())
    ->fromString("# Guide\n\nHost the code on Github.\n\n```\nGithub\n```\n");

$config = LintConfig::recommended()->withRule('acme:product-name');

foreach ($document->lint($config) as $problem) {
    echo $problem->severity->value.' '.$problem->ruleId.': '.$problem->message."\n";
}

echo $document->fix($config)->toMarkdown();
```

````text
warning acme:product-name: Write "GitHub" with a capital H.
# Guide

Host the code on GitHub.

```
Github
```
````

The rule reads blocks by kind, so the code block keeps `Github` as written.

## The context

`LintContext` gives a read-only view of the document:

- `source(): string`: the whole source;
- `blocks(): list<LintBlock>`: every block, with its `kind` (such as
  `paragraph`, `atx-heading`, `list-item`, `fenced-code`, or `gfm:table`), its
  `range`, and its nesting `depth`;
- `inlines(): list<LintInline>`: inline nodes with their `kind` and `range`,
  filled when the definition sets `includeInlines: true`;
- `slice(SourceRange $range): string`: the source text of a range.

## Diagnostics and fixes

`new LintDiagnostic(string $message, SourceRange $range, ?LintFix $fix = null)`
reports one problem at a byte range of the source.

`LintFix::replace()`, `insert()`, and `delete()` build a fix, and each one
takes a description of the change. [`fix()`](../fixing.md) applies them like
the fixes of built-in rules.

## The definition

`new LintRuleDefinition()` takes:

- `name` (`string`): lowercase letters, digits, and hyphens, starting with a
  letter; the rule id is `extension-name:name`;
- `summary` (`string`): one non-empty sentence;
- `factory` (`callable(): LintRule`): creates the rule;
- `defaultSeverity` (`LintSeverity`, default `LintSeverity::Error`);
- `fixable` (`bool`, default `false`): must be `true` for a rule that attaches
  fixes;
- `includeInlines` (`bool`, default `false`): fills `inlines()`.

A config treats the qualified id like a built-in one: `withSeverity()`,
`withoutRule()`, and `select()` accept it.

## Limits and failures

Every exception on this list lives in `Alto\Markdown\Exception`:

- An invalid name or an empty summary throws `InvalidExtensionException` when
  you create the definition.
- A diagnostic with an empty message, a range outside the source, or a fix
  from a rule that is not declared fixable throws `InvalidLintResultException`
  when `lint()` runs.
- `acme:product-name` on a document whose profile lacks the extension throws
  `UnknownLintRuleException` when `lint()` runs:

```php
use Alto\Markdown\Exception\UnknownLintRuleException;
use Alto\Markdown\Lint\LintConfig;
use Alto\Markdown\Markdown;

try {
    Markdown::github()->fromString("# Guide\n")->lint(LintConfig::none()->withRule('acme:product-name'));
} catch (UnknownLintRuleException $exception) {
    echo $exception->getMessage()."\n";
}
```

```text
Unknown lint rule "acme:product-name".
```

Next, [Extensions](../../extensions.md) covers the other contracts an
extension can implement.
