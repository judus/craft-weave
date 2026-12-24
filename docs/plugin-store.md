# Weave · Craft Plugin Store

## Short description

Render Craft content in Twig. Inspect a CSS class and know which template to override.

## Categories

- [Templating](https://plugins.craftcms.com/categories/templating)
- [Development](https://plugins.craftcms.com/categories/development)

## Keywords

Twig, templates, Matrix, blocks, components, theme inheritance, template overrides, multisite, rendering, template hints

## Overview

You’ve just inherited a Craft site. The client wants the job title above the photo, but only on compact staff cards. Where do you start?

Inspect a card in DevTools. Its class is `block--person--compact`. That gives you the filename for the change, even if nobody has written the template yet.

**Weave gives your team a shared naming convention for Twig templates and the HTML they render.** For a Matrix entry of type `person`, you can request the compact variant in Twig.

```twig
{{ weave.block(person, 'compact') }}
```

Weave looks for these templates in order, checking each name across the active theme and its parents before moving to the next.

1. `blocks/block--person--compact.twig`
2. `blocks/block--person.twig`
3. `blocks/block.twig`

Even when the stock `block.twig` renders the card, the class stays `block--person--compact`. You can style it separately today and add the compact template when the markup needs to change. The same selector still works.

### From one component to a whole site

- Start with a single field or render an entry’s content tab in Craft’s field order.
- Render Matrix blocks, collections and assets with the same naming conventions.
- Share a base theme across projects and override individual templates for each site.
- Enable template hints in development to see which files Weave tried and which one rendered the component.

You control the HTML, styling and build tools. The next developer knows where to look, even if that’s you six months from now.
