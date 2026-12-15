# Extension points

Every extension implements `ExtensionInterface`, from `Alto\Markdown\Extension`,
plus the contracts of the behavior it adds. Choose the narrowest contract
that owns that behavior.

## Contracts

Each contract adds one method that yields definitions:

| Interface | Method | Adds |
| --- | --- | --- |
| `BlockExtensionInterface` | `blocks()` | Block syntax and its output |
| `InlineExtensionInterface` | `inlines()` | Inline syntax and its output |
| `HtmlDecoratorExtensionInterface` | `htmlDecorators()` | Changes to the HTML of native nodes |
| `DocumentTransformExtensionInterface` | `documentTransforms()` | Render-only changes to the document structure |
| `LinkDestinationRewriterExtensionInterface` | `linkDestinationRewriters()` | Rewritten link and image destinations |
| `LintExtensionInterface` | `lintRules()` | Lint rules and their fixes |
| `FormatterExtensionInterface` | `formatterPasses()` | Formatting passes |
| `StatsExtensionInterface` | `statsMetrics()` | Document metrics |

`ExtensionInterface` itself requires `name(): string`. Definitions, contexts,
and value objects under `Alto\Markdown\Extension` are public unless marked
`@internal`.

Reading files or the network is no contract of its own: an extension that
needs it takes a `ResourceResolver`, from `Alto\Markdown\Resource`, that your
application injects, as [Resources](resources.md) shows.

## Registration

`with(ExtensionInterface ...$extensions): MarkdownFactory` compiles the
definitions and returns a new factory, and the original keeps its profile:

```php
use Alto\Markdown\Extension\Highlight\HighlightExtension;
use Alto\Markdown\Markdown;

$base = Markdown::github();
$extended = $base->with(new HighlightExtension());

echo $base->toHtml("==Note==\n");
echo $extended->toHtml("==Note==\n");
```

```html
<p>==Note==</p>
<p><mark>Note</mark></p>
```

Extension names and local definition names form qualified ids such as
`acme:callout`. Definitions with invalid names, reserved parser triggers, or
conflicting contracts throw `InvalidExtensionException`, from
`Alto\Markdown\Exception`, while `with()` compiles the profile.

## Trust boundary

Extensions are PHP code, so the application trusts them. HTML renderers and
decorators escape dynamic values through their output context. Formatter
passes and lint fixes return edits that Alto checks against the source.
Resource access comes only from a resolver that the application injects.

Next, [Custom extensions](custom.md) builds a decorator, an inline syntax, and
a metric.
