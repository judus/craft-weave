# Render your first page

By the end you’ll have a page with two public fields and one custom template. Use a local Craft 5 project and [install Weave](../README.md). Leave the plugin settings at their defaults.

## 1. Set up a small page

Create a Single with the handle `home`, a URL and a section template of `home.twig`. If your site already has a homepage, use a test section with its own URL and substitute its handle in the expected entry class.

Give its entry type two tabs. Use Plain Text for all three fields.

| Tab | Field handle | Example value |
| --- | --- | --- |
| Content | `heading` | Forest walks |
| Content | `introText` | Meet at the gate. |
| Internal | `editorNote` | Check opening hours. |

Save the entry. Weave reads the custom fields on the tab named `Content` by default. Choose public fields deliberately. Tab names organize rendering and do not enforce access permissions.

## 2. Render the entry

Create `templates/home.twig` in the Craft project. A minimal page body is enough for this exercise.

```twig
<main>
    {{ weave.view(entry) }}
</main>
```

Open the entry URL. In DevTools, expand the main element. Ignoring whitespace, you should see this markup.

```html
<main>
    <div class="entry--home">
        <div class="field--heading">Forest walks</div>
        <div class="field--intro-text">Meet at the gate.</div>
    </div>
</main>
```

The entry class comes from the section. Field classes come from their layout handles. Try moving Introduction above Heading in the field layout. The two fields change order on the next uncached render. The internal note stays out of the page.

## 3. Find the running template

With Craft dev mode enabled locally, create `config/weave.php` or add the setting to your existing configuration.

```php
<?php
return ['hints' => true];
```

Reload outside any cache tag. Look for `field--heading` in the HTML comments. The checked path ends in `fields/types/plain-text.twig`. The unchecked paths include `fields/field--heading.twig`, a place to specialize this field. [Learn to read hints](guides/debugging.md).

## 4. Change the tag

Create `themes/default/twig/fields/field--heading.twig`. Create its parent directories as needed. Leave the routed page in `templates/`.

```twig
<h1{{ attr(attributes) }}>{{ value|e }}</h1>
```

Reload. You should see `<h1 class="field--heading">Forest walks</h1>` and the hints should now select your file. `attr(attributes)` retains Weave’s generated class. `|e` escapes the plain text. The introduction still uses the stock field template.

This file applies to every field called `heading` in this theme. If the change belongs only to the homepage, put it in an [entry override](guides/entries.md) instead. Remove the temporary hints setting when you finish.

[Choose a rendering helper](concepts/rendering.md) · [Documentation](index.md)
