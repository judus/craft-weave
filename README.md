# Weave

Convention-based rendering for Craft CMS 5.12+. Start with a content model, style the generated markup and override the smallest Twig template that needs a structural change.

This is a local development version. No public release or distribution license has been selected.

## First page

Give the entry type a tab called **Content**. Add plain text fields and a Matrix field with the handle `blocks`. Give nested types their own Content tabs. In a routed Twig template, write:

```twig
{{ weave.view(entry) }}
```

The generic entry template emits an article and calls `weave.fields(entry)`. In a page with its own layout you can call that helper directly. Weave leaves ordinary Craft partials, `entry.render()` and the native `{% render %}` tag alone.

## Twig API

| Call | Result |
| --- | --- |
| `weave.fields(entry)` | Nonempty custom fields in public tab order |
| `weave.field(entry, 'heading')` | Explicit selection of a single layout handle |
| `weave.view(entries, 'teaser')` | One named presentation per entry, without an extra list |
| `weave.blocks(entry.blocks)` | Sibling sections keyed by effective entry type |
| `weave.items(value, field)` | A list of items keyed by the containing field |
| `weave.asset(entry.coverImage, 'hero')` | First asset, or an individual Asset |
| `weave.assets(entry.gallery, 'tile')` | Each asset in order |

Entry operations accept one entry, a query, an eager-loaded collection, an array of entries or null. Asset variants and block variants are optional. A variant identifies a presentation. Its template can choose transforms, image sizes and loading behavior.

### Field selection

```twig
{{ weave.fields(entry, { only: ['introText', 'heading'] }) }}
{{ weave.fields(entry, { tab: 'Content', without: ['heading'] }) }}
{{ weave.fields(entry, { tab: 'Contact', only: ['phone', 'email'] }) }}
```

Automatic rendering requires the configured content tab even on a single-tab layout. An explicit `only` or `field()` can select across tabs. Pass a tab to constrain that selection. An empty list renders nothing. Unknown tabs, options, duplicate requests and out-of-scope handles fail before rendering. Exclusions apply last. Craft determines whether each field is empty.

Choose public content deliberately. An editorial tab is an authoring convention. Access control remains the responsibility of the site. Keep internal data off the public tab and avoid rendering a whole related entry when you only need a teaser.

Bundled field templates handle plain text, Matrix, Entries, Assets, Link and Content Block. Other types need a project or shared template. Escape text in custom Twig. For rich text, use the field type’s supported safe rendering API.

## Template selection

| Operation | Candidates, in order, within the indicated directory |
| --- | --- |
| Default view | `entries/entry--home.twig`, `entries/entry.twig` |
| Named view | `entries/entry--home--teaser.twig` only |
| Block | `blocks/block--forest-story--compact.twig`, `blocks/block--forest-story.twig`, `blocks/block.twig` |
| Item | `items/item--services.twig`, `items/item.twig` |
| List shell | `items/items.twig` |
| Field | `fields/field--plain-text--intro-text.twig`, `fields/field--intro-text.twig`, `fields/field--plain-text.twig`, `fields/field.twig` |
| Asset | `assets/asset--image--cover-image.twig`, `assets/asset--image.twig`, `assets/asset.twig` |

A view uses the section handle, or the effective type for a sectionless entry. A block always uses the effective type. Each candidate is checked in the project, configured shared directories in order, then Weave. The first file wins even if its output is empty. Missing named views raise a template error. Recursing into the same entry presentation raises a circular-render error.

A Matrix field named `blocks` gets the stream template. Other Matrix fields default to collections. Override `fields/field--matrix--blocks.twig` to change the stream itself. For another stream such as `sidebarBlocks`, add `fields/field--sidebar-blocks.twig` and call `{{ weave.blocks(value) }}`. The Assets field handle becomes the default asset variant.

### Override one piece

Each entry, block and item template receives the native `entry`. An item also receives `field`. Asset templates receive `asset`. Field templates receive `element`, `field` and `value`. Each presentation gets `name`, `className` and `attributes`. Use `attr(attributes)` to retain the requested CSS class even when a generic file renders it. The list shell receives the already rendered `items`.

```twig
{# blocks/block--forest-story.twig #}
{% extends '_weave/blocks/block' %}
{% block content %}
    {{ weave.field(entry, 'coverImage') }}
    <div class="story">{{ weave.fields(entry, { without: ['coverImage'] }) }}</div>
{% endblock %}
```

```twig
{# fields/field--related-pages.twig #}
{% extends '_weave/fields/_base' %}
{% block content %}
    {{ weave.view(value, 'teaser') }}
{% endblock %}
```

```twig
{# entries/entry--home--teaser.twig #}
<a{{ attr(attributes) }} href="{{ entry.url|e }}">{{ entry.heading|e }}</a>
```

The base field wrapper suppresses empty output. For a different root tag, write the markup directly. When overriding a generic template, extend an explicitly named lower layer to avoid inheriting yourself.

## Shared templates and debugging

Optional host configuration in `config/weave.php`, assuming an installed Composer package with a templates directory:

```php
return [
    'contentTab' => 'Content',
    'hints' => true,
    'templateRoots' => [
        'studio' => CRAFT_VENDOR_PATH . '/example/weave-studio/templates',
    ],
];
```

Use `_studio/...` to reference that library and `_weave/...` for package defaults. Roots accept directories or Craft aliases. Each must exist. Hints default to off and require Craft dev mode. View source to see missed paths, the winning template and the suggested override. Hints show logical Twig paths and never include field values.

## Development

Use PHP 8.4 with the committed development lockfile. Run `composer install`, then `composer check` for validation, PSR-12, PHPStan and PHPUnit without a database. In the sibling `weave-demo` project, `composer check` adds Craft integration tests with unsaved entries.

The library checkout disables Craft’s installer for itself. The host enables the installer and symlinks the package. Craft 5.12.6 currently requires Yii 2.0.55, which has known advisories. Keep this installation local. No project-wide security exceptions are configured.
