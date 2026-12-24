# A grid inside a content stream

An editor places a service grid between two stories. The grid has one heading, and each service has its own title. Model that directly in Craft.

| Owner | Content tab |
| --- | --- |
| Page | Matrix `blocks` allowing the type `serviceGrid` |
| Service grid | Plain Text `gridHeading` and Matrix `services` allowing `service` |
| Service | Plain Text `cardTitle` and `introText` |

Add two services to the grid. In the routed page template, render the stream.

```twig
{{ weave.blocks(entry.blocks) }}
```

The `blocks` stream keeps the order the editor chose. Inside `block--service-grid`, the `services` field gets a collection with `items--services` around the whole grid and `item--services` on each card.

## Change the card

Create `themes/default/twig/items/item--services.twig`. Extend the stock card so it can suppress empty results.

```twig
{% extends '@weave/weave/items/item.twig' %}
{% block content %}
    {% if item.cardTitle %}<h3>{{ item.cardTitle|e }}</h3>{% endif %}
    {{ weave.field(item, 'introText') }}
{% endblock %}
```

Clear both fields on one service. The empty card drops out. Clear them on every service and the collection wrapper drops out too. The grid heading is independent.

## Change the grid

Use the [list wrapper](../guides/collections.md) in `themes/default/twig/items/items--services.twig` to introduce `ul` and `li` tags. The card template stays the same. If the first card needs a different design, choose its variant while iterating the original field value.

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
