# Themes

## Source order

A source contains a private `twig/` directory and optionally `images.php` and `frontend/`. The default order is `default → weave`. The bundled `weave` source supplies the final fallback.

For each [template candidate](templates.md), search in this order.

1. Active theme.
2. Parent chain, nearest first.
3. Direct libraries declared by the theme and each ancestor, child first, in declaration order.
4. Bundled source.

The first occurrence of each source wins. Libraries contribute only their own files. A specific parent template outranks a generic child template.

## Twig API

| Signature | Result |
| --- | --- |
| `weave.theme(name)` | Scoped renderer for a registered source |
| `weave.template(path)` | First exact logical path in source order |
| `weave.parentTemplate()` | Same filename after the declaring source |
| `weave.themeUrl(path)` | Public URL relative to the active theme |
| `weave.sourceUrl(path, source = null)` | Public URL relative to the explicit or declaring source |

Select a theme in a section’s routed Twig template. Nested renders retain it across sites. Pass `weave` explicitly to macros and isolated includes.

```twig
{% set weave = weave.theme('forest') %}
{{ weave.view(entry) }}
```

## Template references

| Reference | Behavior |
| --- | --- |
| `weave.template('layout/styles')` | Searches for `layout/styles.twig` |
| `'@weave/default/layout/styles.twig'` | Targets one source directly |
| `weave.parentTemplate()` | Continues the current lookup for inheritance |

Logical paths omit `.twig`. Direct references require it. Missing files raise errors. Inside source templates, use the variable `weave` for `parentTemplate()` and implicit `sourceUrl()` so Twig can bind the declaring file.

```twig
{% extends weave.parentTemplate() %}
{% block styles %}
    {{ parent() }}
    <link rel="stylesheet" href="{{ weave.sourceUrl('css/main.css')|e }}">
{% endblock %}
```

## Publishing

```bash
php craft weave/publish/twig forest
php craft weave/publish/frontend forest
```

Each command independently copies stock resources and `WEAVE-LICENSE.md` into `themes/forest/twig/` or `themes/forest/frontend/`. Existing target files and symlinks on the destination path prevent copying. Registration and updates remain project responsibilities.

URL helpers accept relative paths. The project builds and serves assets. The bundled source has no public URL. The optional frontend starter may change independently of the Twig API.

[Reference](index.md) · [Source settings](configuration.md)
