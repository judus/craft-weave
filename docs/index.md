# Weave · Craft 5

[Installation and usage](../README.md)

| Reference | Contents |
| --- | --- |
| [Rendering](rendering.md) | Twig API, field selection, collections, images, caching |
| [Templates](templates.md) | Naming, lookup order, variables, fallbacks, debugging |
| [Themes](themes.md) | Sources, inheritance, scope, URLs, publishing |
| [Configuration](configuration.md) | Settings, image presets, console commands |
| [Extensions](extensions.md) | Element identities, field aliases, registration events |

## Conventions

| Term | Example | Meaning |
| --- | --- | --- |
| Family | `block` | Rendering role or Craft element type |
| Identity | `person` | Effective handle or collection name |
| Variant | `compact` | Optional presentation name |
| Source | `default` | Directory containing private Twig templates |
| Theme | `default → weave` | Active source and its lookup order |

`{{ weave.block(person, 'compact') }}` requests `blocks/block--person--compact.twig` for an entry of type `person`. The class remains `block--person--compact` even when `blocks/block.twig` renders the entry.

Craft routes pages through `templates/`. Project overrides start in `themes/default/twig/`. No configuration or publishing step is required.
