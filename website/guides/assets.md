# Choose one image or render a gallery

The project selects assets. Weave determines the presentation of each one. For a single image from an Assets query, select the first result before rendering.

```twig
{{ weave.view(entry.coverImage.one(), 'hero') }}
```

For an array, use `|first` after checking that the array has a member. To render the entire query or eager-loaded collection in order, pass it to `weave.view(entry.gallery, 'tile')`. There is no list wrapper around a stream of native views.

## Let the field choose

Rendering `{{ weave.field(entry, 'coverImage') }}` uses the field handle as the default asset variant. An image then tries `assets/asset--image--cover-image.twig`, `assets/asset--image.twig` and finally `assets/asset.twig`. The stock image template uses the original image.

For a gallery, put the following in `themes/default/twig/fields/field--gallery.twig`. The field owns the figure and the image order. Each individual asset can have its own tile template.

```twig
<figure{{ attr(attributes) }}>
    {{ weave.view(value, 'tile') }}
</figure>
```

A slideshow or a randomized selection can have its own field template. Keep that choice separate from [how an individual image is transformed](responsive-images.md).

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
