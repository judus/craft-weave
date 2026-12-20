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
| `weave.items(value, field)` | Render each item, then the collection wrapper keyed by the field |
| `weave.item(entry, field, 'featured')` | Render one entry using the item templates without a wrapper |
| `weave.asset(entry.coverImage, 'hero')` | First asset, or an individual Asset |
| `weave.assets(entry.gallery, 'tile')` | Each asset in order |

The plural operations and `view()` accept a query, eager-loaded collection, array or null. The entry renderers also accept one entry. Pass a single entry to `item()`. Variants are optional. A variant identifies a presentation. Its template can choose transforms, image sizes and loading behavior.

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
| Item | `items/item--services--featured.twig`, `items/item--services.twig`, `items/item.twig` |
| Collection | `items/items--services--compact.twig`, `items/items--services.twig`, `items/items.twig` |
| Field | `fields/field--plain-text--intro-text.twig`, `fields/field--intro-text.twig`, `fields/field--plain-text.twig`, `fields/field.twig` |
| Asset | `assets/asset--image--cover-image.twig`, `assets/asset--image.twig`, `assets/asset.twig` |

A view uses the section handle, or the effective type for a sectionless entry. A block always uses the effective type. Each candidate is checked in the project, configured shared directories in order, then Weave. The first file wins even if its output is empty. Missing named views raise a template error. Recursing into the same entry presentation raises a circular-render error.

A Matrix field named `blocks` gets the stream template. Other Matrix fields default to collections. Override `fields/field--matrix--blocks.twig` to change the stream itself. For another stream such as `sidebarBlocks`, add `fields/field--sidebar-blocks.twig` and call `{{ weave.blocks(value) }}`. The Assets field handle becomes the default asset variant.

### Override one piece

Each entry, block and item template receives the native `entry`. An item also receives `field`. Asset templates receive `asset`. Field templates receive `element`, `field` and `value`. Field templates also get the resolved `type`. Each presentation gets `name`, `variant`, `className` and `attributes`. The variant is the requested kebab-case name or null, even if a more general template wins. Use `attr(attributes)` to retain the requested CSS class even when a generic file renders it. The collection template receives `field` and the already rendered nonempty `items` in order. If every item renders empty, the wrapper is skipped.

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

### Collections and individual items

A collection and its items resolve independently. For a Matrix field called `services`, the bundled templates emit `items--services` on the list and `item--services` on each card. Calling `weave.items(value, field, 'compact')` requests the compact variant of both. To change only the container, add this template.

```twig
{# items/items--services.twig #}
<div{{ attr(attributes) }}>
    {% for item in items %}{{ item }}{% endfor %}
</div>
```

For grouping, reordering or per-item variants, take control in the field template. Here the field template owns the list structure.

```twig
{# fields/field--services.twig #}
<div{{ attr(attributes) }}>
    {% for card in value %}
        {{ weave.item(card, field, loop.first ? 'featured' : null) }}
    {% endfor %}
</div>
```

### Asset variants

A project or a shared package can implement image behavior in `assets/asset--image.twig`. An explicit `weave.asset(entry.image, 'coverImage')` and the default renderer for an Assets field named `coverImage` both supply `variant == 'cover-image'`. A generic image override can adjust loading, select a native transform or call a project service. Weave never guesses a transform handle.

### Field identities

The resolved field type selects templates. The effective layout handle determines `name` and `className`. A CKEditor field with handle `description` tries `field--ckeditor--description`, `field--description`, `field--ckeditor`, then `field`, while retaining `field--description` as its CSS class.

Project `fieldTypes` mappings override package registrations, then built-ins. CKEditor is the sole built-in alias. Other classes default to their kebab-case short name. An unregistered class named `Field` raises a configuration error. Aliases must be kebab-case. Different classes can share an identity when they expose compatible values.

Register package aliases in the plugin or module initialization code before Weave first renders a field.

```php
use Maduser\Craft\Weave\FieldTypes;
use Maduser\Craft\Weave\RegisterFieldTypesEvent;
use yii\base\Event;

Event::on(
    FieldTypes::class,
    FieldTypes::EVENT_REGISTER_FIELD_TYPES,
    static function (RegisterFieldTypesEvent $event): void {
        $event->register(\Example\Color\Field::class, 'color-picker');
    }
);
```

Each listener registers separately so conflicting identities for one class at the same priority raise an error, even when the project also overrides that class. As with any PHP map, identical literal keys in a single config array collapse before Weave receives the array.

## Shared templates and debugging

Optional host configuration in `config/weave.php`, assuming an installed Composer package with a templates directory:

```php
return [
    'contentTab' => 'Content',
    'hints' => true,
    'fieldTypes' => [
        \Example\Color\Field::class => 'swatch',
    ],
    'templateRoots' => [
        'studio' => CRAFT_VENDOR_PATH . '/example/weave-studio/templates',
    ],
];
```

Use `_studio/...` to reference that library and `_weave/...` for package defaults. Roots accept directories or Craft aliases. Each must exist. Hints default to off and require Craft dev mode. View source to see missed paths, the winning template and the suggested override. Hints show logical Twig paths and never include field values.

## Development

Use PHP 8.4 with the committed development lockfile. Run `composer install`, then `composer check` for validation, PSR-12, PHPStan and PHPUnit without a database. In the sibling `weave-demo` project, `composer check` adds Craft integration tests with unsaved entries.

The library checkout disables Craft’s installer for itself. The host enables the installer and symlinks the package. Craft 5.12.6 currently requires Yii 2.0.55, which has known advisories. Keep this installation local. No project-wide security exceptions are configured.
