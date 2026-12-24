# Render a Matrix stream

Use a stream when each nested entry should decide its own layout. A Matrix field with the handle `blocks` gets this behavior automatically when rendered through `weave.fields(entry)`. Other Matrix fields default to [collections](collections.md).

To render just that stream in your own page, call the helper directly.

```twig
{{ weave.blocks(entry.blocks) }}
```

Each entry selects a template by its effective entry type. For a `forestStory` with a `coverImage` field on its Content tab, place the image outside the text container in `themes/default/twig/blocks/block--forest-story.twig`.

```twig
{# blocks/block--forest-story.twig #}
{% extends '@weave/weave/blocks/block.twig' %}
{% block content %}
    {{ weave.field(entry, 'coverImage') }}
    <div class="story">{{ weave.fields(entry, { without: ['coverImage'] }) }}</div>
{% endblock %}
```

The explicit parent supplies the classed outer element. The `without` option prevents the image from appearing twice. For an entirely different outer element, write the element yourself and keep `attr(attributes)`.

## Another stream

For a Matrix field named `sidebarBlocks`, put `{{ weave.blocks(value, 'compact') }}` in `fields/field--sidebar-blocks.twig`. Each member gets the compact variant, with no extra field wrapper. If you already have one nested entry, use `weave.block(entry, 'compact')`.

[Build a service grid](../examples/service-grid.md)

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
