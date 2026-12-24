# Extend a shared theme

Start with [Default and Forest](../guides/multisite.md). Both need the base layout stylesheet. Forest also needs a second file. Assume the project serves `/themes/default/css/main.css` and `/themes/forest/css/main.css`.

## Default owns the shared link

Create `themes/default/twig/layout/styles.twig`.

```twig
{% block styles %}
    <link rel="stylesheet" href="{{ weave.sourceUrl('css/main.css')|e }}">
{% endblock %}
```

`sourceUrl` uses the source that supplied the template. Even from Forest, this link points at Default.

## Forest extends the same file

Create `themes/forest/twig/layout/styles.twig`.

```twig
{% extends weave.parentTemplate() %}
{% block styles %}
    {{ parent() }}
    <link rel="stylesheet" href="{{ weave.themeUrl('css/main.css')|e }}">
{% endblock %}
```

`parentTemplate()` finds the next implementation of `layout/styles.twig`. Twig’s `parent()` renders the inherited block. `themeUrl` uses the active theme. If another theme later extends Forest and needs Forest’s own file, use `sourceUrl` for that link as well.

## Include the result

In the page head, after choosing the active renderer, include the logical path.

```twig
{% include weave.template('layout/styles') %}
```

Default emits one link. Forest emits two, with Default first. Remove the Forest override to inherit the shared template unchanged. Your project owns building and serving the files. Weave only constructs the URLs.

For a fixed source outside a Weave template, pass its name explicitly, for example `weave.sourceUrl('css/main.css', 'default')`. Configure the base in [source settings](../../docs/configuration.md).

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
