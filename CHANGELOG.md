# CHANGELOG

## [Unreleased]

- Rework documentation.
- Fix inline traversal events: they follow the inline tree in document order
  and no longer report consumed emphasis, strikethrough, and link delimiters
  as text. `DocumentStats` word and character counts no longer include those
  delimiters, and lint rules and extension contexts see the same events.

## [0.9.0] - 2026-08-07

- Initial release.

[0.9.0]: https://github.com/altophp/markdown/releases/tag/v0.9.0
