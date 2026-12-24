# Cache a fragment with Craft

Keep the data lookup and the render inside Craft’s native cache tag. For a public page whose output is the same for all visitors to its URL, start with a page fragment.

```twig
{% cache %}
    {{ weave.view(entry) }}
{% endcache %}
```

## Reuse a teaser across pages

Choose the fragment boundary in Twig. For a saved entry whose output depends only on the active theme, site, entry and variant, you can use the optional key helper.

```twig
{% cache globally using key weave.cacheKey(entry, 'teaser') %}
    {{ weave.view(entry, 'teaser') }}
{% endcache %}
```

The helper returns a string. Its optional third argument distinguishes uses such as `'sidebar'` and `'search'`. Use the same scoped renderer for both calls. A key does not track dependencies. Weave reports rendered elements and field owners to Craft. Keep queries inside the fragment so Craft can track changes to membership and ordering. A warm outer fragment skips all inner renders. Keep personalised output outside globally cached markup and clear template caches after deploying template changes.

The key includes theme, element class, element ID, site ID, variant and scope. Use different scopes for different output. If the same entry renders differently by permission or request parameters, leave that output outside the shared fragment or vary the key appropriately.

## Check invalidation

Load the page twice, edit a related entry that the fragment renders, then reload after Craft processes the change. If you cache both a page and a child fragment, a hit on the outer page skips the child entirely. Keep anything that must always be fresh outside all enclosing cache tags.

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
