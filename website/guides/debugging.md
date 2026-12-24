# Find the template that ran

Enable Craft dev mode locally. Set `'hints' => true` in [Weave configuration](../../docs/configuration.md), then inspect the page source outside a cache tag. For a heading with the override from the [first page](../getting-started.md), expect this trace.

```html
<!-- Weave | theme default
  [ ] @weave/default/fields/field--plain-text--heading.twig
  [ ] @weave/weave/fields/field--plain-text--heading.twig
  [x] @weave/default/fields/field--heading.twig
-->
```

The first line names the active theme. `[ ]` means Weave tried that file. `[x]` marks the selected template. In `@weave/weave/` the first name is the namespace and the second is the bundled source.

## When the trace is missing

- Check the field has a value and belongs to the selected tab. Empty fields are skipped.
- Inspect Craft’s debug log for templates that returned empty output. A comment would make an empty card appear nonempty.
- Move the render outside the cache tag while debugging. Weave suppresses hints while Craft collects cache dependencies. A warm fragment skips rendering altogether.
- A missing native presentation or unsupported stock field can show a diagnostic marker in development. Explicit template misses, invalid configuration and exceptions inside Twig still raise errors.

## Circular renders

Read the reported chain from the repeated request back to its first appearance. A missing teaser can fall back to a full page that renders the same relation again. Give that teaser its own template with just the fields it needs.

A request includes the active theme, presentation family, normalized name, field type and variant where applicable. Saved elements use their Craft ID and site ID. Unsaved elements use the object instance and site. A field, item or collection also identifies its field layout instance. The winning template and CSS class have no effect on cycle detection.

For collections, the ordered input and the member strategy, including its normalized native variant, matter. A wrapper for cards A and B can render B and C through the same field. Returning to A and B with the same strategy while the original wrapper is active is a cycle, even if Craft fetched fresh copies. Order and repetitions count. Weave reads an iterable once and keeps the Twig `items` variable as rendered markup. Siblings can reuse a request after it returns or throws.

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
