# Weave

Convention-based rendering for Craft CMS 5.12.8+. Start with a content model, style the generated markup and override the smallest Twig template that needs a structural change.

This is an unreleased development version. Weave ships as a single edition with all features under the [Craft License](LICENSE.md).

## Install in a Craft project

With the package available to Composer, run these commands from the Craft project root.

```sh
composer require maduser/craft-weave
php craft plugin/install weave
php craft weave/themes
```

A new installation reports `default -> weave`. You can render immediately. To override one file, create it under `themes/default/twig/`. Publishing a full copy is optional. Create private Twig directories before adding explicit sources to `config/weave.php`.

## First page

Give the entry type a tab called **Content**. Add plain text fields and a Matrix field with the handle `blocks`. Give nested types their own Content tabs. In a routed Twig template, write:

```twig
{{ weave.view(entry) }}
```

The generic entry template emits a single classed `div` and calls `weave.fields(entry)`. In a page with its own layout you can call that helper directly. Weave leaves ordinary Craft partials, `entry.render()` and the native `{% render %}` tag alone.

## Twig API

| Call | Result |
| --- | --- |
| `weave.fields(entry)` | Nonempty custom fields on the configured content tab |
| `weave.field(entry, 'heading')` | Explicit selection of a single layout handle |
| `weave.view(elements, 'teaser')` | Native presentation of each Craft element in order |
| `weave.view(entry.coverImage.one(), 'hero')` | One selected asset |
| `weave.view(entry.gallery, 'tile')` | All gallery assets |
| `weave.block(entry, 'compact')` | One structural block by effective entry type |
| `weave.blocks(entry.blocks)` | A stream of blocks |
| `weave.items(value, field)` | A collection with field-specific cards |
| `weave.item(row, 'services', 'featured')` | One bespoke item without a collection wrapper |
| `weave.items(results, 'products', 'grid', view: 'teaser')` | Grid wrapper with each element’s native teaser |

`view()`, `blocks()` and `items()` take an individual subject, a query, an eager-loaded collection or any ordered iterable. A null input or an empty stream emits nothing. Blocks require entries. Choose a single asset in the caller with `.one()` on a query or `|first` on an array. The asset-specific Twig methods have been removed.

Omit the variant or pass `null` for the default presentation. Weave normalizes variant names to kebab case, so `coverImage`, `cover_image` and `cover-image` select the same presentation. Its template can choose transforms, image sizes and loading behavior. Weave validates the name before fetching or iterating content. An empty string or a path such as `cover/image` raises an error even when the content is empty.

### Field selection

```twig
{{ weave.fields(entry, { only: ['introText', 'heading'] }) }}
{{ weave.fields(entry, { tabs: ['Content', 'Media'], without: ['heading'] }) }}
{{ weave.fields(entry, { tabs: ['Contact'], only: ['phone', 'email'] }) }}
```

- Automatic rendering selects only `contentTab` (default `Content`). A missing default is an error even when the layout has just one tab.
- `tabs` uses exact stored tab names in the requested order, then Craft’s field order within each tab. Use a list even for one tab. The old `tab` option is invalid.
- `only` selects fields in the supplied handle order across the layout, or within the specified `tabs`. `weave.field()` is an explicit single-handle selection.
- `tabs: []` selects no tabs. `only: []` selects no fields. `without` subtracts handles last. Craft determines which values are empty.
- Options must be lists of unique, nonblank strings. Unknown options, missing tabs and handles outside the selected scope fail before any field renders.

Choose public content deliberately. An editorial tab is an authoring convention. Access control remains the responsibility of the site. Keep internal data off the public tab and avoid rendering a whole related entry when you only need a teaser.

Stock templates cover Craft’s built-in fields except Users, Addresses and JSON. These three and unhandled field types fall through to the stock `fields/field.twig`, which omits the value and can flag the missing renderer in development. A theme may provide a deliberate presentation. Keep private data off public tabs. CKEditor is optional and renders through its native markup object without a raw filter.

Entries, Categories and Tags show escaped titles only. Use a field override for links or teasers. Choices display labels, dates and money use Craft formatting, and Table reads configured columns in order. Keep application-specific formatting and transforms in themes.

## Template selection

| Operation | Candidates, in order, within the indicated directory |
| --- | --- |
| Default view | `entries/entry--home.twig`, `entries/entry.twig` |
| Named view | `entries/entry--home--teaser.twig`, `entries/entry--home.twig`, `entries/entry.twig` |
| Block | `blocks/block--forest-story--compact.twig`, `blocks/block--forest-story.twig`, `blocks/block.twig` |
| Item | `items/item--services--featured.twig`, `items/item--services.twig`, `items/item.twig` |
| Collection | `items/items--services--compact.twig`, `items/items--services.twig`, `items/items.twig` |
| Field | `fields/field--plain-text--intro-text.twig`, `fields/field--intro-text.twig`, `fields/types/plain-text.twig`, `fields/field.twig` |
| Asset | `assets/asset--image--cover-image.twig`, `assets/asset--image.twig`, `assets/asset.twig` |

Field names use the effective layout handle in kebab case. For a CKEditor field named `teaserText`, use `fields/field--ckeditor--teaser-text.twig` for that combination, `fields/field--teaser-text.twig` for that handle across types, or `fields/types/ckeditor.twig` for the field type. The final `fields/field.twig` never coerces the value. With development hints enabled, empty template resolutions go to the debug log so empty cards stay empty. Errors inside chosen templates still propagate.

An entry view uses the section handle, or the effective type for a sectionless entry. A block always uses the effective type. Each candidate is checked across the full active source order before trying the next candidate. The first file wins even if its output is empty. A missing teaser can therefore render a full entry. Add a specific template when that would be inappropriate. Explicit logical paths and parent lookups remain strict. Recursing into the same entry presentation raises a circular-render error.

A Matrix field named `blocks` gets the stream template. Other Matrix fields default to collections. Override `fields/field--matrix--blocks.twig` to change the stream itself. For another stream such as `sidebarBlocks`, add `fields/field--sidebar-blocks.twig` and call `{{ weave.blocks(value) }}`. The Assets field handle becomes the default asset variant.

### Override one piece

A native view and a bespoke item receive `item` and the configured native variable such as `entry`, `asset` or `category`. A block receives `entry` and `item`. Bespoke members and collection wrappers receive `field`, which is null for string identities. Field templates receive `element`, `field` and `value`. Field templates also get the resolved `type`. Each presentation gets `name`, `variant`, `className` and `attributes`. The variant is the requested kebab-case name or null, even if a more general template wins. Use `attr(attributes)` to retain the requested CSS class even when a generic file renders it. The collection template receives `field` and the already rendered nonempty `items` in order. If every item renders empty, the wrapper is skipped.

```twig
{# blocks/block--forest-story.twig #}
{% extends '@weave/weave/blocks/block.twig' %}
{% block content %}
    {{ weave.field(entry, 'coverImage') }}
    <div class="story">{{ weave.fields(entry, { without: ['coverImage'] }) }}</div>
{% endblock %}
```

```twig
{# fields/field--related-pages.twig #}
{% extends weave.template('fields/_base') %}
{% block content %}
    {{ weave.view(value, 'teaser') }}
{% endblock %}
```

```twig
{# entries/entry--home--teaser.twig #}
<a{{ attr(attributes) }} href="{{ entry.url|e }}">{{ entry.heading|e }}</a>
```

The base field wrapper suppresses empty output. Stock field types resolve `fields/_base.twig` through the active theme. A project or base theme can override that file once. Inside that override, use `{% extends weave.parentTemplate() %}` to reuse the next wrapper. For a different root tag, write the markup directly. When overriding a generic template use `weave.parentTemplate()` or an explicitly named lower layer to avoid inheriting yourself.

The shared field partials also use the active source order. Override `fields/_scalar.twig` for email, number, plain text and range, `fields/_choice.twig` for single choices, `fields/_choices.twig` for multiple choices, or `fields/_titles.twig` for related titles. To change just one type, override its file under `fields/types/`.

### Collections and individual items

A collection and its items resolve independently. For a Matrix field called `services`, the bundled templates emit `items--services` on the container and `item--services` on each card. Calling `weave.items(value, field, 'compact')` requests the compact variant of both.

The default `view: false` uses bespoke item templates. Pass the actual layout field or a collection name. Only a field-backed entry can fall through to `items/item.twig`. Named collections and other member types require `items/item--<name>--<variant>.twig` or `items/item--<name>.twig`. Missing those files is a contract error.

`view: true` uses the default native presentation. `view: 'teaser'` selects the native teaser. These paths bypass item lookup entirely. Only the collection wrapper receives the collection variant. MCB’s paginated project listing and people relation exercise both sources of collection identity.

```twig
{{ weave.items(results, 'projects', view: 'teaser') }}
{{ weave.items(value, field, view: 'teaser') }}
```

The bundled item template renders its `content` block once. If the result is empty or whitespace, `weave.item()` returns no markup and `weave.items()` omits that card. If every card is empty, the container disappears too. A custom block can still render an icon or other markup for an entry with no public field values.

The stock collection places the item elements directly inside a `div`. A theme can choose list semantics for a particular collection.

```twig
{# items/items--services.twig #}
<ul{{ attr(attributes) }}>
    {% for item in items %}<li>{{ item }}</li>{% endfor %}
</ul>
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

A project or a shared package can implement image behavior in `assets/asset--image.twig`. An explicit `weave.view(entry.image.one(), 'coverImage')` and the default renderer for an Assets field named `coverImage` both supply `variant == 'cover-image'`. A generic image override can adjust loading, select a native transform or call a project service. Weave never guesses a transform handle.

### Responsive images

`weave.image(item, 'cover-image')` prepares one Craft image asset. It returns `attributes` for the img and an ordered list of `sources` for picture. The helper renders no HTML. Use those arrays directly or include the replaceable stock partial.

```twig
{# assets/asset--image--cover-image.twig #}
{% include weave.template('assets/_picture') with {
    image: weave.image(item, 'cover-image'),
    attributes: attributes|merge({alt: item.alt ?? '', fetchpriority: 'high'})
} %}
```

The partial puts the supplied attributes on the img and omits picture when there are no sources. The stock asset template requests the original with `weave.image(item)`. This also works for SVG. A theme can pass `variant` explicitly when it uses matching preset names. Field templates still choose which assets to show and how to group them.

```php
// themes/forest/images.php
return [
    'cover-image' => [
        'formats' => ['webp', 'jpg'],
        'transform' => ['width' => 480, 'height' => 270, 'densities' => [1, 2]],
        'sources' => [
            '(min-width: 900px)' => ['width' => 1200, 'height' => 360],
            '(min-width: 600px)' => ['width' => 800, 'height' => 320],
        ],
    ],
];
```

- Each registered source may supply a trusted `images.php` beside `twig/`. The active theme's normal search order applies even in an inherited template. The first matching kebab-case key supplies the entire preset. Unknown keys, invalid configuration and raster transforms on SVG raise errors.
- `transform` supplies the default size. Each optional media query declares an independent Craft transform with a positive integer width or height. The browser uses the first matching source. Put larger minimum widths first.
- Only `formats` applies to every size. The last format supplies the default img. Omit formats to let Craft choose. Densities belong to each size separately. Omit them for one URL. Craft generates the URLs, dimensions and density descriptors.
- Craft tracks the asset in native template caches. Invalidate cached markup when deploying preset or template changes.

### Element identities

`php craft weave/elements` prints the live definitions. Craft’s registered classes derive a kebab-case family, a plural folder and a camel-case variable. Entries use their section or nested type, assets their kind, tags and categories their group, and global sets their handle. With no identity resolver, `weave.view(user, 'avatar')` tries `users/user--avatar.twig` then `users/user.twig`. Weave never dumps an unknown object.

Provide only the properties that change in `config/weave.php`.

```php
return [
    'elementTypes' => [
        Event::class => [
            'identity' => static fn(Event $event) => $event->calendar->handle,
        ],
    ],
];
```

Package listeners on `ElementTypes::EVENT_REGISTER_ELEMENT_TYPES` call `RegisterElementTypesEvent::register($class, $options)` before the first lookup. Native, package and project definitions merge by property in that order. `family`, `folder` and `variable` override the derived names. `identity` supplies one nonempty handle or is null to remove the resolver. Keep callbacks in PHP. Two classes sharing a family must both declare it explicitly and agree on folder, variable and whether identities exist. A call site cannot override the family. Registered subclasses have their own definitions. Unregistered subclasses use their nearest registered ancestor.

### Field identities

The resolved field type selects templates. The effective layout handle determines `name` and `className`. A CKEditor field with handle `description` tries the following paths in order, retaining `field--description` as its CSS class.

1. `fields/field--ckeditor--description.twig`
2. `fields/field--description.twig`
3. `fields/types/ckeditor.twig`
4. `fields/field.twig`

A handle override such as `fields/field--link.twig` applies to **any** field named `link`. A type default such as `fields/types/link.twig` applies to Link fields regardless of handle, unless a more specific template wins. Use a type-and-handle override when two layouts reuse the same handle for different kinds of data.

When updating an earlier checkout, move type defaults to `fields/types/<type>.twig` and update any explicit Twig references such as `@weave/weave/fields/types/plain-text.twig`. Keep handle and type-and-handle filenames unchanged.

Project `fieldTypes` mappings override package registrations, then built-ins. CKEditor is the sole built-in alias. Other classes default to their kebab-case short name. An unregistered class named `Field` or a third-party class sharing a native field name or the CKEditor alias has a null type. Only handle and generic templates participate until an alias is registered. Aliases must be kebab-case. Different classes can share an identity when they expose compatible values.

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

## Configuration

Weave works without a `config/weave.php` file. When you need overrides, return an array with any of these case-sensitive keys.

| Key | Default | Accepted value |
| --- | --- | --- |
| `contentTab` | `'Content'` | Nonblank tab name used by `weave.fields()` |
| `hints` | `false` | PHP boolean. Hints also require Craft dev mode |
| `defaultTheme` | `'default'` | Handle of a registered theme |
| `sources` | `[]` | Map of source handles to options. An empty map enables the implicit default theme |
| `elementTypes` | `[]` | Element class names mapped to presentation options |
| `fieldTypes` | `[]` | Map of PHP field class names to kebab-case aliases |

Craft selects the active environment and merges its file settings with stored plugin settings. Weave checks the resulting keys and PHP types before Craft casts values. A typo such as `defualtTheme`, an obsolete key such as `templateRoots`, or a string such as `'false'` for `hints` stops startup. Check both `config/weave.php` and stored project settings when tracking down a reported key.

Each source accepts `path`, `publicUrl`, `extends` and `uses`. Nested errors identify the option, for example `sources.forest.uses[0]`. Fix the referenced source or alias before retrying.

## Themes and sources

A project can use Weave directly or extend an optional base theme. Project templates own site-specific markup, queries and CSS. A base theme can supply reusable components and layout conventions. Stock entries, blocks, collections and items each use one classed `div`. A Matrix stream has no extra field wrapper. The built-in asset and link templates use their native media and link tags.

A source is a directory with a private `twig/` subdirectory. A theme selects a source and its ordered dependencies for one rendering. With no configuration, place overrides in `themes/default/twig/`. The plugin supplies the final fallback in the `weave` source. Craft keeps its entry points in `templates/`.

For example, use this layout for a shared design and a forest site.

```text
templates/
    index.twig
    forest.twig
themes/
    default/
        twig/layout/styles.twig
        twig/blocks/block--hero.twig
        frontend/css/main.css
    forest/
        twig/layout/styles.twig
        twig/fields/field--heading.twig
        frontend/css/main.css
web/themes/
    default/css/
    forest/css/
```

Register sources in `config/weave.php`. The optional `path` points to the source root, one level above `twig/`. This example assumes an installed news package.

```php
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

A source has at most one parent. For every candidate, Weave checks the child, its ancestors, direct libraries from each level in child-first declaration order, then the built-ins. The first occurrence of a duplicate wins. A library contributes only its own files. In the example, the order is `forest → default → news → weave`. A specialised parent hero outranks a generic child block.

Use lowercase kebab-case handles. The name `weave` is reserved. Each configured source must have a distinct, existing `twig/` directory. Missing dependencies, cycles and unknown theme selections fail explicitly. PHP collapses duplicate keys in a literal array before Weave sees it.

`php craft weave/themes` prints lookup orders and lists other local source folders without enabling them. Discovery only runs in this command. To migrate older projects, replace `templateRoots` with named sources and explicit `uses` lists. Rename each private source’s `templates/` to `twig/`. Keep Craft's routed `templates/` directory in place. Keep source directories outside the web root.

### Scope and composition

Point a Craft section at `forest.twig` for the relevant site. For a one-line entry point use `{{ weave.theme('forest').view(entry) }}`. For a page with several calls, bind the renderer locally.

```twig
{% set weave = weave.theme('forest') %}
{% extends weave.template('layout/html') %}

{% block content %}
    {{ weave.view(entry) }}
{% endblock %}
```

For an embedded design, limit the scope with Twig.

```twig
{% with { weave: weave.theme('forest') } %}
    {{ weave.view(project, 'teaser') }}
{% endwith %}
```

Nested Weave renders receive the same renderer, even for entries from another site. Ordinary includes inherit Twig context. Pass `weave` explicitly to macros and isolated includes, for example `{% include weave.template('layout/nav') with { weave: weave } only %}`. A local scope never mutates the global default.

- `weave.template('layout/html')` takes a logical path without the extension and returns the first matching explicit reference in the active order. It does no presentation fallback.
- `weave.parentTemplate()` continues the same filename after the declaring source. A missing implementation raises an error. Twig's `parent()` renders the inherited block.
- `{% include '@weave/news/components/byline.twig' %}` targets one registered source directly. Explicit references require the full filename, including `.twig`. The `@weave/` namespace is reserved for site Twig. A miss there never searches the Craft templates directory.
- Use the canonical `weave` variable for `parentTemplate()` and implicit `sourceUrl()`. A Twig node visitor binds the declaring file during compilation. Calls through a different variable cannot infer that file.

Weave loads only `.twig` templates. Store inline SVG markup in a Twig template like `icons/logo.twig`. Ordinary names such as `_default/layout/styles` go to Craft, including site-specific partials. Weave does not register public template routes. Clear compiled templates after changing source registrations or updating the plugin.

### Publishing resources

```sh
php craft weave/publish/twig base
php craft weave/publish/twig forest
php craft weave/publish/frontend forest
cd themes/forest/frontend
npm install
npm run dev
```

Each command works independently. The target is `themes/<theme>/twig/` or `themes/<theme>/frontend/` under the Craft project root. Use a lowercase kebab-case handle other than `weave`. Registration is separate. Existing destination files or symlinks on the destination path stop publication before copying. The commands leave unrelated files, source registration and inheritance alone.

The project maintains its copies. Each publish command includes the Craft License as `WEAVE-LICENSE.md` alongside the copied files. Remove local Twig files for which the parent should win. The frontend includes plain CSS, `package.json` and `vite.config.js`. Run `npm run build` in that frontend to produce the theme’s `dist/assets/` and `dist/.vite/manifest.json`. The project chooses how to serve those assets and how to integrate a development server. Weave never starts Node.

### Frontend assets

The plugin keeps stock Twig under `themes/weave/twig/` and optional native CSS under `themes/weave/frontend/css/`. Rendering needs only the templates. Weave inserts no stylesheet tags and leaves public deployment to the project. The reserved `weave` source has no public URL.

A project can start with its own CSS, import selected files, or publish the entire stock CSS directory and link its `main.css` first. Preserve the relative paths for native imports. The example uses ordinary selectors and import order. `main.css` loads variables, native HTML defaults, page layout and then styles named after generated classes. Each theme owns its frontend entry point and any build tools.

`critical.css` is a separate example for projects that inline a subset of the styles. It reuses files from `main.css`. Resolve those imports before inlining and choose the subset for the actual page. The demo loads only the full entry points.

In the shared `layout/styles.twig`, reference the asset published by the declaring source.

```twig
{% block styles %}
    <link rel="stylesheet" href="{{ weave.sourceUrl('css/main.css') }}">
{% endblock %}
```

The forest override can append a bundle for the active theme.

```twig
{% extends weave.parentTemplate() %}
{% block styles %}
    {{ parent() }}
    <link rel="stylesheet" href="{{ weave.themeUrl('css/main.css') }}">
{% endblock %}
```

Include that file with `{% include weave.template('layout/styles') %}`. Omit the child template to inherit unchanged, or supply a standalone replacement. The default public base is `/themes/{handle}`. Root-relative URLs, HTTP(S) bases and Yii aliases are supported. From a routed Craft template use `weave.themeUrl('css/main.css')` or explicitly name a source with `weave.sourceUrl('css/main.css', 'default')`. Pass relative file paths. The project owns publishing, bundling and versioning. Weave never probes for a missing asset or silently switches bundles.

## Native Craft caching

Choose the fragment boundary in Twig. For a saved entry whose output depends only on the active theme, site, entry and variant, you can use the optional key helper.

```twig
{% cache globally using key weave.cacheKey(entry, 'teaser') %}
    {{ weave.view(entry, 'teaser') }}
{% endcache %}
```

The helper returns a string. Its optional third argument distinguishes uses such as `'sidebar'` and `'search'`. Use the same scoped renderer for both calls. A key does not track dependencies. Weave reports rendered elements and field owners to Craft. Keep queries inside the fragment so Craft can track changes to membership and ordering. A warm outer fragment skips all inner renders. Keep personalised output outside globally cached markup and clear template caches after deploying template changes.

## Debugging

Set `hints` to true in Craft dev mode to see the active theme and the paths Weave tried in lookup order. Each HTML comment marks misses with `[ ]` and the selected template with `[x]`. Missing native presentations and unsupported stock fields show a marker with the requested template name and PHP type. Empty inputs and intentionally empty templates stay empty. While Craft collects fragment dependencies Weave suppresses both markers and hint comments. Render inside the tag for that protection. Broken templates and invalid configuration still raise errors. A circular render reports the active chain, including the theme and element IDs. For example, a forest theme may delegate a view to the default theme. If that view calls back into the same forest view for the same entry, Weave stops at the return call.

A request includes the active theme, presentation family, normalized name, field type and variant where applicable. Saved elements use their Craft ID and site ID. Unsaved elements use the object instance and site. A field, item or collection also identifies its field layout instance. The winning template and CSS class have no effect on cycle detection.

For collections, the ordered input and the member strategy, including its normalized native variant, matter. A wrapper for cards A and B can render B and C through the same field. Returning to A and B with the same strategy while the original wrapper is active is a cycle, even if Craft fetched fresh copies. Order and repetitions count. Weave reads an iterable once and keeps the Twig `items` variable as rendered markup. Siblings can reuse a request after it returns or throws.

## Development

Use PHP 8.4 with Craft’s required PHP extensions and PDO MySQL, Composer 2, Bash, OpenSSL and the MariaDB server and client tools on Linux. No running database service or demo checkout is needed.

```sh
composer install
composer check
```

The full check validates both manifests, checks the launcher, runs PSR-12 and PHPStan, then runs all four PHPUnit suites. For focused work use the following commands.

| Command | Scope |
| --- | --- |
| `composer test:unit` | Plugin contracts, no database |
| `composer test:twig` | Real Twig with fixture sources, no Craft application |
| `composer test:integration` | Public Twig API in a two-site Craft project |
| `composer test:lifecycle` | Install, uninstall and reinstall on blank Craft |
| `composer test:craft` | Both Craft suites in one temporary MariaDB instance |

The private Composer project in `tests/craft` enables Craft’s installer and symlinks the checkout. Craft commands install its locked dependencies automatically. After changing plugin requirements update the host lock with `composer --working-dir=tests/craft update maduser/craft-weave -W`.

Each Craft run starts a socket-only MariaDB server in a private temporary directory. It installs the requested projects with generated credentials and a clean environment. Each test boots in a separate PHP process with fresh storage. Content writes roll back after each test. The lifecycle suite owns a separate database. The launcher removes both sites and the server on exit. Tests never load a developer’s `.env`.

After `composer test:host`, use a PHPUnit filter to run a subset, for example `bash tests/run-craft Integration --filter RenderingTest`.

Run `composer check:distribution` before releasing. Keep Composer’s advisory blocking enabled for both new installations and dependency refreshes.
