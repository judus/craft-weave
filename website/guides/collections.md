# Render a collection

A collection and its items resolve independently. For a Matrix field called `services`, the bundled templates emit `items--services` on the container and `item--services` on each card. Calling `weave.items(value, field, 'compact')` requests the compact variant of both.

The default `view: false` uses bespoke item templates. Pass the actual layout field or a collection name. Only a field-backed entry can fall through to `items/item.twig`. Named collections and other member types require `items/item--<name>--<variant>.twig` or `items/item--<name>.twig`. Missing those files is a contract error.

`view: true` uses the default native presentation. `view: 'teaser'` selects the native teaser. These paths bypass item lookup entirely. Only the collection wrapper receives the collection variant. For a named collection and element teasers, see the [project listing](../examples/project-listing.md).

## Pick a wrapper

The bundled item template renders its `content` block once. If the result is empty or whitespace, `weave.item()` returns no markup and `weave.items()` omits that card. If every card is empty, the container disappears too. A custom block can still render an icon or other markup for an entry with no public field values.

The stock collection places the item elements directly inside a `div`. For a list, create `themes/default/twig/items/items--services.twig`. Each `item` here is already rendered HTML.

```twig
{# items/items--services.twig #}
<ul{{ attr(attributes) }}>
    {% for item in items %}<li>{{ item }}</li>{% endfor %}
</ul>
```

## Feature one card

For per-item variants, take control in the field template. Create `themes/default/twig/fields/field--services.twig`. This bypasses the collection wrapper.

```twig
{# fields/field--services.twig #}
<div{{ attr(attributes) }}>
    {% for card in value %}
        {{ weave.item(card, field, loop.first ? 'featured' : null) }}
    {% endfor %}
</div>
```

For a Matrix field named `services` the first card now tries `items/item--services--featured.twig`. The next cards start at `items/item--services.twig`. [See an example with nested fields](../examples/service-grid.md).

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
