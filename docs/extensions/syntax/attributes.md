# Attributes

`AttributesExtension` lets authors add HTML attributes to Markdown elements
with a `{...}` list, limited to the attribute names your `AttributesPolicy`
allows:

```php
use Alto\Markdown\Extension\Attributes\AttributesExtension;
use Alto\Markdown\Extension\Attributes\AttributesPolicy;
use Alto\Markdown\Markdown;

$markdown = Markdown::github()->with(
    new AttributesExtension(new AttributesPolicy(['id', 'class', 'title'])),
);

echo $markdown->toHtml(<<<'MD'
{#intro .lead title="Welcome home"}
# Hello
MD);
```

```html
<h1 class="lead" id="intro" title="Welcome home">Hello</h1>
```

## Syntax

A list holds `#id`, `.class`, and `name="value"` entries. Classes from the
element and the list are merged without duplicates, and attributes native to
the element, such as the `href` of a link, take precedence.

### Before a block

A list on its own line decorates the next sibling block, as the first example
shows.

### After a block

Prefix the list with `:` to decorate the previous sibling:

```markdown
> Quoted text
> {: .quoted}
```

```html
<blockquote>
<p class="quoted">Quoted text</p>
</blockquote>
```

### Inline

A list right after an inline element decorates that element:

```markdown
Read the *important*{.accent} note.
```

```html
<p>Read the <em class="accent">important</em> note.</p>
```

## Options

`new AttributesPolicy()` takes:

- `allowed` (`list<string>`, default `['id', 'class']`): the attribute names
  authors may write, matched case-insensitively;
- `maxAttributes` (`int`, default `32`): entries in one list, from 1 to 256;
- `maxListBytes` (`int`, default `1024`): bytes in one list, from 16 to 65536;
- `maxValueBytes` (`int`, default `512`): bytes in one value, at most
  `maxListBytes`.

`new AttributesExtension()` without a policy allows `id` and `class`.

## Limits and failures

- An entry whose name is missing from `allowed` is dropped, and the other
  entries apply.
- A list over a limit stays in the output as literal text.
- An invalid or duplicated name in `allowed`, an event handler such as
  `onclick`, or a limit out of range throws `InvalidExtensionException`, from
  `Alto\Markdown\Exception`, when you create the policy.

## Security

The policy is an allowlist for attributes that authors write, and it always
rejects event handlers such as `onclick`. URL attributes remain subject to the active HTML
policy, so allow only the attributes you mean to expose to authors.

Next, [Description lists](description-lists.md) add terms and definitions.
