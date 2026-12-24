# Rendering

The `weave` variable is available in Craft site templates. Rendering methods return Twig markup. Escape plain text in custom templates.

## Elements and blocks

| Signature | Output |
| --- | --- |
| `weave.view(elements, variant = null)` | Native view per element |
| `weave.block(entry, variant = null)` | One block by entry type |
| `weave.blocks(entries, variant = null)` | Ordered blocks without a collection wrapper |

`view`, `blocks` and `items` accept a single element, a query, an ordered iterable or `null`. Empty input renders nothing. Blocks require entries. Variants accept a string or `null`.

```twig
{{ weave.view(entry, 'teaser') }}
{{ weave.blocks(entry.blocks) }}
{{ weave.view(entry.gallery, 'tile') }}
```

## Fields

| Signature | Output |
| --- | --- |
| `weave.fields(element, options = {})` | Nonempty custom fields in layout order by default |
| `weave.field(element, handle)` | One field by effective layout handle |

| Option | Selection |
| --- | --- |
| `tabs` | Exact tab names in supplied order. Defaults to `contentTab` |
| `only` | Handles in supplied order. Searches the entire layout unless `tabs` is set |
| `without` | Removes handles from the selection last |

Options require lists of unique, nonblank strings. Unknown tabs, invalid handles and out-of-scope fields raise errors. `only: []` or `tabs: []` selects nothing. Explicit handles can reach internal tabs. Enforce access in the project.

```twig
{{ weave.fields(entry, { tabs: ['Content'], without: ['heading'] }) }}
{{ weave.field(entry, 'heading') }}
```

## Collections

| Signature | Output |
| --- | --- |
| `weave.items(items, field, variant = null, view = false)` | Collection wrapper and nonempty members |
| `weave.item(item, field, variant = null)` | Single card for one element |

`field` accepts a Craft field or string identity. `variant` selects the wrapper. `view` controls member rendering.

| `view` | Member template | Member variant |
| --- | --- | --- |
| `false` | Item | Collection variant |
| `true` | Native element | Default |
| String | Native element | Supplied string |

```twig
{{ weave.items(value, field) }}
{{ weave.item(card, field, 'featured') }}
{{ weave.items(projects, 'projects', 'grid', view: 'teaser') }}
```

The wrapper receives rendered members in order. Empty collections produce no markup. See [item fallback rules](templates.md).

## Images

`weave.image(asset, preset = null)` returns `attributes` for the image and an ordered `sources` list for a picture element. Pass one image asset. Omitting the preset selects the original, including SVG. Raster presets require a supported raster image.

```twig
{% include weave.template('assets/_picture') with {
    image: weave.image(item, 'cover-image'),
    attributes: attributes|merge({alt: item.alt ?? ''})
} %}
```

[Image preset configuration](configuration.md)

## Caching

`weave.cacheKey(element, variant = null, scope = 'view')` returns a string based on active theme, element class, ID, site ID, variant and scope. Requires a saved element and a nonblank scope.

```twig
{% cache globally using key weave.cacheKey(entry, 'teaser') %}
    {{ weave.view(entry, 'teaser') }}
{% endcache %}
```

The key alone registers no dependencies. Craft owns storage and invalidation. Weave registers rendered elements and field owners. Evaluate queries inside the cache tag to track membership and order. Vary keys for additional inputs. A warm outer fragment skips nested renders. Keep personalized output outside shared caches.

[Reference](index.md) · [Theme helpers](themes.md)
