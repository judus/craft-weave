# Choose the fields to render

`{{ weave.fields(entry) }}` follows the order of custom fields on the configured Content tab. It skips empty values. Native properties like `entry.title` belong in your Twig markup.

## Change the order

For the [first page](../getting-started.md), show the introduction before the heading, regardless of layout order.

```twig
{{ weave.fields(entry, { only: ['introText', 'heading'] }) }}
```

To keep the layout order but handle the heading yourself, use `{{ weave.fields(entry, { tabs: ['Content'], without: ['heading'] }) }}`. To select a single field directly, use `{{ weave.field(entry, 'introText') }}`.

- Automatic rendering selects only `contentTab` (default `Content`). A missing default is an error even when the layout has just one tab.
- `tabs` uses exact stored tab names in the requested order, then Craft’s field order within each tab. Use a list even for one tab.
- `only` selects fields in the supplied handle order across the layout, or within the specified `tabs`. `weave.field()` is an explicit single-handle selection.
- `tabs: []` selects no tabs. `only: []` selects no fields. `without` subtracts handles last. Craft determines which values are empty.
- Options must be lists of unique, nonblank strings. Unknown options, missing tabs and handles outside the selected scope fail before any field renders.

Explicit `only` and `weave.field` can reach internal fields. Use exact layout handles. A tab is a rendering convention, so keep authorization checks in the project.

## Change one field’s markup

For a Plain Text introduction, create `themes/default/twig/fields/field--intro-text.twig`.

```twig
<p{{ attr(attributes) }}>{{ value|e }}</p>
```

To specialize only the Plain Text version of that handle, use `fields/field--plain-text--intro-text.twig` instead. If you want the stock wrapper and empty-output behavior, extend `weave.template('fields/_base')` and replace its `content` block.

## Override a shared field template

A CKEditor field named `description` retains the class `field--description` across the following candidates.

1. `fields/field--ckeditor--description.twig`
2. `fields/field--description.twig`
3. `fields/types/ckeditor.twig`
4. `fields/field.twig`

A handle override applies across field types. A type override applies across handles. For example, `fields/field--link.twig` handles any field called `link` while `fields/types/link.twig` handles Link fields without a more specific template.

Within `fields/`, `_scalar.twig` serves email, number, plain text and range, `_choice.twig` serves single choices, `_choices.twig` serves multiple choices and `_titles.twig` serves related titles. These partials follow the active theme’s lookup order.

[Field types, variables and empty output](../../docs/templates.md)

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
