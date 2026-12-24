# Project listing

Build a paginated grid where each project uses the same teaser it uses elsewhere. Assume a section with handle `projects` whose entries have titles and public URLs.

## Define the teaser first

Create `themes/default/twig/entries/entry--projects--teaser.twig`. This avoids falling back to the full entry on the listing.

```twig
<a{{ attr(attributes) }} href="{{ entry.url|e }}">{{ entry.title|e }}</a>
```

## Render one page of results

In the routed listing template, let Craft paginate the query. Pass just the current page to Weave.

```twig
{% set query = craft.entries().section('projects').limit(12) %}
{% paginate query as pageInfo, projects %}

{{ weave.items(projects, 'projects', 'grid', view: 'teaser') }}

{% if pageInfo.prevUrl %}<a href="{{ pageInfo.prevUrl|e }}">Previous</a>{% endif %}
{% if pageInfo.nextUrl %}<a href="{{ pageInfo.nextUrl|e }}">Next</a>{% endif %}
```

The second `projects` in the call names the collection. The wrapper receives `items--projects--grid`. Each entry receives `entry--projects--teaser` from its own section and the explicit `view`. Change `grid` to `list` and the teaser remains the same.

With no results the collection contributes no HTML. Supply your own empty message in the page template. Use one [Craft pagination tag](https://craftcms.com/docs/5.x/reference/twig/tags.html#paginate) per request.

[Collection modes](../guides/collections.md) · [Entry variants](../guides/entries.md)

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
