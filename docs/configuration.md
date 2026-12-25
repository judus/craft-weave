# Configuration

Optional project file `config/weave.php`.

| Setting | Default | Type |
| --- | --- | --- |
| `contentTab` | `'Content'` | Exact field layout tab name |
| `hints` | `false` | Boolean. Development comments and missing-renderer markers in Craft dev mode |
| `publicHints` | `false` | Boolean. Publish template comments in every environment, including cached HTML |
| `defaultTheme` | `'default'` | Registered source handle |
| `sources` | `[]` | Source definitions by handle |
| `elementTypes` | `[]` | Element options by PHP class |
| `fieldTypes` | `[]` | Field aliases by PHP class |

Unknown keys and invalid types raise configuration errors. See [extensions](extensions.md) for type mappings.

## Public template hints

```php
<?php
return ['publicHints' => true];
```

Visitors can inspect theme names and logical template paths in the HTML source. This option works independently of `hints` and Craft dev mode. Clear cached HTML and regenerate static pages after changing it. See [diagnostics](templates.md).

## Sources

An empty map enables the implicit default theme. Explicit definitions require distinct, existing `twig/` directories and a registered default theme. Handles use lowercase kebab case starting with a letter. `weave` is reserved.

| Option | Default | Value |
| --- | --- | --- |
| `path` | `themes/<handle>` under the project root | Source root path or Yii alias |
| `publicUrl` | `/themes/<handle>` | Root-relative URL, HTTP(S) URL or alias |
| `extends` | None | One parent handle |
| `uses` | `[]` | Ordered list of library handles |

```php
<?php
return [
    'sources' => [
        'default' => [],
        'forest' => ['extends' => 'default'],
    ],
];
```

[Source order and publishing](themes.md)

## Image presets

Define presets in `images.php` beside the source’s `twig/` directory. The first matching key in source order supplies the entire preset. Unknown presets raise errors.

```php
<?php
return [
    'cover-image' => [
        'formats' => ['webp', 'jpg'],
        'transform' => ['width' => 480, 'height' => 270, 'densities' => [1, 2]],
        'sources' => [
            '(min-width: 900px)' => ['width' => 1200, 'height' => 360],
        ],
    ],
];
```

- `transform` defines the fallback. Each `sources` key is a media query with an independent transform. Order matters.
- Each transform requires a positive integer `width` or `height`. Optional keys include `mode`, `position`, `quality`, `upscale`, `interlace`, `fill` and `densities`.
- `densities` lists distinct positive scale factors per transform.
- `formats` applies to all sizes. The final format supplies the fallback image. Omit the list for Craft’s native format selection.

## Inspection

| Command | Output |
| --- | --- |
| `php craft weave/themes` | Source order and unregistered local themes |
| `php craft weave/elements` | Registered classes, families, folders, variables and identity resolvers |

[Reference](index.md) · [Rendering](rendering.md)
