# Weave

Convention-based Twig rendering for Craft CMS.

Weave derives template names and CSS classes from Craft elements, fields and presentation variants. It provides automatic template resolution, stock templates and theme inheritance.

## Requirements

- Craft CMS ^5.12.8
- PHP ^8.2

## Installation

```bash
composer require maduser/craft-weave
php craft plugin/install weave
```

## Usage

```twig
{{ weave.view(entry) }}
{{ weave.view(entry, 'teaser') }}
{{ weave.fields(entry) }}
{{ weave.field(entry, 'heading') }}
{{ weave.blocks(entry.blocks) }}
```

## Template resolution

For an entry in the `projects` section, request the `teaser` variant.

```twig
{{ weave.view(entry, 'teaser') }}
```

Weave checks these templates in order and renders the first match.

```text
entries/entry--projects--teaser.twig
entries/entry--projects.twig
entries/entry.twig
```

The generated CSS class retains the requested identity regardless of which template renders the entry.

```html
<div class="entry--projects--teaser">
    ...
</div>
```

Project overrides belong in `themes/default/twig/`.

## Features

- Convention-based template resolution
- Predictable CSS class generation
- Presentation variants
- Automatic field rendering
- Matrix blocks and collections
- Responsive image presets
- Theme inheritance and shared template sources
- Native Craft template caching integration
- Configurable template hints

## Documentation

- [Reference](docs/index.md)
- [Rendering](docs/rendering.md)
- [Templates](docs/templates.md)
- [Themes](docs/themes.md)
- [Configuration](docs/configuration.md)
- [Extensions](docs/extensions.md)

## License

[Craft License](LICENSE.md)
