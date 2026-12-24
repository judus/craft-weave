# Use a different design for one site

Suppose most sites share a layout but Forest needs a different heading. Keep the same content model. Choose the design in the routed Twig template for each site.

## Register two themes

Create `themes/default/twig/` and `themes/forest/twig/` in the Craft project first. In `config/weave.php`, register both sources.

```php
<?php
return [
    'sources' => [
        'default' => [],
        'forest' => ['extends' => 'default'],
    ],
];
```

Check `php craft weave/themes` for `forest → default → weave`.

## Choose the renderer

Use `{{ weave.view(entry) }}` in the usual page template. For the Forest site, point the section’s template setting at `forest.twig` and create `templates/forest.twig`.

```twig
{% set weave = weave.theme('forest') %}
<main>{{ weave.view(entry) }}</main>
```

Add `themes/forest/twig/fields/field--heading.twig` for the Plain Text heading on the [first page](../getting-started.md).

```twig
<h1{{ attr(attributes) }}><span>Forest</span> {{ value|e }}</h1>
```

Forest now adds a label. The heading on the default site stays unchanged. Both retain `field--heading`. If you also have a more specific `field--plain-text--heading.twig` in a parent, override that filename in Forest. [Specificity comes first](../concepts/template-resolution.md). The same approach works for one section or a redesign with its own entry point.

## Limit a design to one component

```twig
{% with { weave: weave.theme('forest') } %}
    {{ weave.view(entry) }}
{% endwith %}
```

Nested renders keep the active renderer, even across sites. Normal includes inherit Twig context. Pass `weave` explicitly to macros and isolated includes. Leaving the local scope restores the outer renderer.

[Share a parent template](../examples/shared-themes.md) · [Check which template won](debugging.md)

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
