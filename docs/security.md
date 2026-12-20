# Security

Treat Markdown as untrusted input. Alto renders safe HTML by default, and your
application owns request limits, path authorization, and the extensions it
installs.

```php
use Alto\Markdown\Markdown;

echo Markdown::github()->toHtml(
    "Click [here](javascript:alert(1)).\n\n<script>alert(1)</script>\n",
);
```

```html
<p>Click <a href="">here</a>.</p>
&lt;script&gt;alert(1)&lt;/script&gt;
```

Alto never fetches a link or an image, and the default policy escapes raw
HTML and filters unsafe link and image schemes. The text of a filtered link stays, with an
empty `href` that points at the current page: style or script it if that
matters to your readers. Every generated text and attribute is escaped for its
HTML context.

- [Policies](security/policies.md): choose how raw HTML and URLs are handled.
- [Sanitize](security/sanitize.md): keep authored HTML through an allowlist.
- [Validate](security/validate.md): bound the input and check each boundary.
- [Files and resources](security/files.md): confine file reads, includes, embeds, and saves.

## Report a vulnerability

Report a suspected vulnerability privately through the repository's
**Report a vulnerability** button, or see the
[org-wide security policy](https://github.com/altophp/.github/blob/main/.github/SECURITY.md).
Keep exploit details for the private report.

Continue with [Policies](security/policies.md).
