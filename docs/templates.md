# Templates

## Resolution

Paths are relative to the source’s `twig/` directory. For each filename, Weave checks every source in [theme order](themes.md). The first existing file wins, including when its output is empty.

| Family | Identity | Directory |
| --- | --- | --- |
| `entry` | Section handle, otherwise entry type | `entries/` |
| `block` | Effective entry type | `blocks/` |
| `asset` | Asset kind | `assets/` |
| `items`, `item` | Field handle or explicit name | `items/` |
| `field` | Effective layout handle | `fields/` |

Names normalize to kebab case. `coverImage`, `cover_image` and `cover-image` resolve identically. Empty strings, paths and booleans are invalid variants.

### Element, block and collection lookup

```text
<family>--<identity>--<variant>.twig
<family>--<identity>.twig
<family>.twig
```

Omit missing segments. Without an identity, a named variant starts at `<family>--<variant>.twig`. For example, `users/user--avatar.twig` falls back to `users/user.twig`. A missing teaser can fall back to a full view. Only entries rendered as cards through a Craft field can use `items/item.twig`. Other bespoke cards require a specific template.

### Field lookup

For a Plain Text field with handle `introText`, the class stays `field--intro-text`.

```text
fields/field--plain-text--intro-text.twig
fields/field--intro-text.twig
fields/types/plain-text.twig
fields/field.twig
```

An unresolved type skips both type-dependent paths. See [field aliases](extensions.md).

## Variables

Every presentation receives `weave`, `name`, `variant`, `className` and `attributes`. The requested class remains first in `attributes.class` through fallback.

| Template | Additional variables |
| --- | --- |
| Native view | `item` and the configured variable, e.g. `entry` or `asset` |
| Block | `entry`, `item`, `field` set to `null` |
| Field | `element`, `field`, `value`, `type` |
| Collection | `items` as rendered markup, `field` |
| Card | `item`, native variable, `field` |

A string collection identity sets `field` to `null`. Preserve the class on the root element, e.g. in `themes/default/twig/fields/field--heading.twig`.

```twig
<h1{{ attr(attributes) }}>{{ value|e }}</h1>
```

## Stock behavior

- Entries, blocks, collections and cards use `div` wrappers. The default entry renders its content tab.
- A Matrix field named `blocks` renders a stream. Other Matrix fields render collections.
- Assets fields pass their handle as the asset variant. Entries, Categories and Tags fields render escaped titles.
- Users, Addresses, JSON and unsupported field types omit values by default. CKEditor uses native markup.
- `fields/_base.twig` wraps nonempty content. Shared field partials include `_scalar`, `_choice`, `_choices` and `_titles`.

## Diagnostics

HTML comments list attempted paths in order. `[ ]` marks a miss and `[x]` the selected file. Empty output never adds a comment.

- `hints` requires Craft dev mode. It enables comments, debug logging for empty output and missing-renderer markers. Craft cache dependency collection suppresses these diagnostics.
- [`publicHints`](configuration.md) enables comments only, including in production and cached fragments.

Markers identify missing native views and unsupported fields. Missing required cards, explicit template misses, invalid configuration, Twig errors and circular renders raise exceptions.

[Reference](index.md) · [Rendering](rendering.md)
