# The browser’s DOM is an index into the source code

You’ve just joined an agency. A colleague hands you a Craft site you’ve never worked on. The client wants a little less space above the job title on compact staff cards. The full-size cards should stay exactly as they are.

Where do you start?

Open DevTools and inspect a card.

```html
<div class="block--person--compact">
```

That one class tells you what you’re looking at and where to look next. It’s a block, it represents a person, and you’re seeing the compact variant.

Look for `block--person--compact.css` first. If it doesn’t exist, check `block--person.css`. Want to know whether all blocks share some default spacing? Open `block.css`.

If the change needs different markup, follow the same path in Twig.

| Scope | Stylesheet | Template |
| --- | --- | --- |
| This variant | `frontend/css/blocks/block--person--compact.css` | `templates/blocks/block--person--compact.twig` |
| Person blocks | `frontend/css/blocks/block--person.css` | `templates/blocks/block--person.twig` |
| All blocks | `frontend/css/blocks/block.css` | `templates/blocks/block.twig` |

You’ve found the right part of the project before you’ve even met the developer who built it.

## Why this matters to a team

A shared CSS framework can give everyone the same set of classes and still leave every developer with a different way of naming the things the framework didn’t anticipate. Over several projects, the next person has to learn both the framework and each predecessor’s workarounds.

Weave starts with a smaller agreement. Give every rendered component a predictable identity. Generate that identity consistently from what the developer asked to render. Use it to name the template and, by convention, the stylesheet.

Two developers can write very different CSS and still know where to find each other’s work.

## One name, two ways to specialize

Twig and CSS have different jobs. For the person block, Weave looks for the compact template first, then the person template, then the generic block template. The first match renders the markup. **Even if `block.twig` renders the card, its class is still `block--person--compact`.**

CSS can apply rules from all three levels at once. Here’s one way a theme could express that convention, keeping the generated class first in the HTML class attribute.

```css
/* block.css */
[class^="block--"] {
    position: relative;
}

/* block--person.css */
.block--person .job-title,
[class^="block--person--"] .job-title {
    margin-block-start: 1rem;
}

/* block--person--compact.css */
.block--person--compact .job-title {
    margin-block-start: 0.25rem;
}
```

With those styles loaded in that order, the compact card gets the smaller gap. You can ship the change without writing a line of Twig. If the client later wants the job title in a different place, add `block--person--compact.twig`. The stylesheet already has the right name and the selector still works.

Weave supplies the presentation class and resolves Twig templates. The theme chooses how to organize, build and load its CSS. DevTools shows which rules actually apply.

The demo’s Forest cover is a real example. Inspect `asset--image--cover-image` and open `assets/asset--image--cover-image.css` in Forest. It controls the crop. In Weave’s optional CSS, `assets/asset--image.css` sets the image display and `assets/asset.css` limits the width. Each file lives under its theme’s `frontend/css/`.

## What’s worth sharing?

A project teaser and a motorcycle teaser might have identical markup today. Tomorrow the motorcycle teaser might need a price and a list of specifications. Keeping two small templates can make it obvious where to make that change and which other pages it will affect.

When two components really do share a design decision, Twig inheritance and includes make that decision easy to share. An agency can collect proven patterns in a base theme over time. A project can also work directly with Weave.

The team agrees on how to find a component. The developer still chooses the layout, typography, spacing, animation, responsive behavior, markup and tooling.

## The test for a new idea

> Given a rendered element in the browser, can a developer predict where to look for its template and styles from the CSS class alone, without prior knowledge of the project?
