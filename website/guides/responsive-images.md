# Render responsive images

Use this for an Assets field called `coverImage` restricted to raster images. Choose an image large enough for the widest crop, such as 1600 × 900. Start with the [asset variant](assets.md) and put this override in `themes/default/twig/assets/asset--image--cover-image.twig`.

`weave.image(item, 'cover-image')` prepares one Craft image asset. It returns `attributes` for the `img` and an ordered list of `sources` for `picture`. The helper renders no HTML. Use those arrays directly or include the replaceable stock partial.

```twig
{# assets/asset--image--cover-image.twig #}
{% include weave.template('assets/_picture') with {
    image: weave.image(item, 'cover-image'),
    attributes: attributes|merge({alt: item.alt ?? '', fetchpriority: 'high'})
} %}
```

The partial puts the supplied attributes on the `img` and omits `picture` when there are no sources. The stock asset template requests the original with `weave.image(item)`. This also works for SVG. A theme can pass `variant` explicitly when it uses matching preset names. Field templates still choose which assets to show and how to group them.

Create `themes/default/images.php` with a matching preset.

```php
<?php
// themes/default/images.php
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

## Verify the result

Inspect the `picture` element. At 900px and wider, the first matching crop is 1200 × 360. Between 600px and 899px it is 800 × 320. Below that the 480 × 270 fallback offers 1× and 2× densities. Supply alt text on the asset. Reserve high fetch priority for an important image above the fold.

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
