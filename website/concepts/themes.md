# Themes and sources

Start with two directories in your project.

```text
templates/                 Craft’s routed entry points
themes/default/twig/       Your private overrides
```

A **source** supplies files. A **theme** is the source you select for a render, together with its search order. Without configuration you get `default → weave`. You can add just one file and let the plugin supply everything else.

## When to share

- Put the design for one project in its own theme.
- If several projects share a design, give them a common parent with `extends`. Each source can have one parent.
- If a package supplies independent components, register its source and list it in `uses`. A library contributes its own files. Its parents and dependencies stay out of the importing theme’s lookup.

For each filename the search starts with the active source, continues through its ancestors, checks their libraries starting with the child’s list, and ends at the reserved `weave` source. Repeated sources count only once, at their earliest position.

The active theme follows nested renders, including related entries from another site. Choose it in the section’s Twig entry point. A site name alone never changes the theme.

## A library from a Composer package

Assume a package provides `@vendor/example/news/twig/`. Create `themes/default/twig/` and `themes/forest/twig/` before registering the sources in `config/weave.php`.

```php
<?php
return [
    'defaultTheme' => 'default',
    'sources' => [
        'news' => ['path' => '@vendor/example/news'],
        'default' => ['uses' => ['news']],
        'forest' => [
            'extends' => 'default',
            'publicUrl' => '/themes/forest',
        ],
    ],
    'hints' => true,
];
```

Run `php craft weave/themes`. Forest resolves `forest → default → news → weave`. Clear compiled templates after changing registrations.

[Configure sources](../../docs/configuration.md) · [Try a second design](../guides/multisite.md) · [Share a component](../examples/shared-themes.md)

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
