# Read a class name

Take `block--person--compact` apart from left to right.

| Part | Meaning | Chosen by |
| --- | --- | --- |
| `block` | The rendering family | Calling `weave.block()` |
| `person` | The identity | The entry’s effective type handle |
| `compact` | The variant | The second argument in `weave.block(person, 'compact')` |

Look in `blocks/` for `block--person--compact.twig`. The generated class describes **what you asked for**. To see the file that actually rendered it, use [template hints](../guides/debugging.md).

## Where names come from

A view uses the Craft element. For a section entry the identity is the section handle. For an image asset the identity is `image`. A block uses its entry type, even when the entry has a section. A collection and its cards share the same field handle or explicit name but use `items` and `item` respectively.

A field is a useful exception. Its layout handle gives it the class `field--intro-text`. Its type helps pick a template, so `fields/field--plain-text--intro-text.twig` can win without adding `plain-text` to the class. A layout override changes the effective handle.

## Keep the name on the markup

Use `attr(attributes)` on the element that represents the component. When adding classes, keep the generated one first if your styles use prefix selectors. If you deliberately omit the wrapper, choose where that identity should live.

`coverImage`, `cover_image` and `cover-image` all request `cover-image`. Omit the variant or use `null` for the default. Empty strings, booleans and paths are invalid variants.

[Follow the lookup](template-resolution.md) · [See all families](../../docs/templates.md)

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
