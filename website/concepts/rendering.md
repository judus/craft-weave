# Which helper should I use?

Pick the part of the page that owns the decision. Imagine a service that appears on its own page, in a stream of content, and on a price list.

| What determines the presentation? | Call | Where to look |
| --- | --- | --- |
| The element itself | `weave.view(entry)` | `entries/` for an entry |
| The fields on a layout | `weave.fields(entry)` | `fields/` |
| One field | `weave.field(entry, 'heading')` | `fields/` |
| A nested entry’s type | `weave.block(entry)` | `blocks/` |
| A stream of nested entries | `weave.blocks(entry.blocks)` | `blocks/` for each entry |
| The collection and its cards | `weave.items(value, field)` | `items/` |
| One card in a custom loop | `weave.item(card, field)` | `items/` |

## Follow a single render

The stock entry template calls `weave.fields(item)`. Each nonempty field chooses its own template. A Matrix field called `blocks` passes its entries to `weave.blocks(value)`. A service grid in that stream can contain another Matrix field, `services`, which renders a collection of cards. [See the whole grid](../examples/service-grid.md).

You can start anywhere in that sequence. If the project already has a page template, drop `{{ weave.field(entry, 'heading') }}` into it. Weave participates only where you call it. Existing Twig includes and Craft’s native entry rendering keep their usual behavior.

## Who owns the data?

Your page or field template selects, orders and paginates content. Weave renders the elements you pass in order. A collection wrapper receives rendered markup, so filter or group the elements **before** asking for the wrapper.

[Read a class name](naming.md) · [Compare blocks and collections](../guides/blocks.md)

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
