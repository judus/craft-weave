# Give an entry two views

Start with `{{ weave.view(entry) }}` in the routed template. A section called `home` selects `entries/entry--home.twig` before the stock `entries/entry.twig`. If you only need to change the heading on that page, create `themes/default/twig/entries/entry--home.twig`.

```twig
<article{{ attr(attributes) }}>
    {% if entry.heading %}
        <h1>{{ entry.heading|e }}</h1>
    {% endif %}
    {{ weave.fields(entry, { without: ['heading'] }) }}
</article>
```

The entry owns that heading’s markup. Weave still handles the other fields on the Content tab. If the heading should retain its own field class throughout the site, use the [field override](../getting-started.md) instead.

## A smaller version

For links to Home from another page, create `themes/default/twig/entries/entry--home--teaser.twig`. Assume Home has a URL and a heading.

```twig
<a{{ attr(attributes) }} href="{{ entry.url|e }}">{{ entry.heading|e }}</a>
```

Call `{{ weave.view(home, 'teaser') }}` with the Home entry. The link’s class is `entry--home--teaser`. If the teaser file is absent, Weave tries the section’s full view and then the generic entry. Add the teaser first, especially for related entries that might link back to the current page.

[Render a project listing](../examples/project-listing.md)

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
