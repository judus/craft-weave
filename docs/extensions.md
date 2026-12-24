# Extensions

## Element types

Weave discovers registered Craft elements on first lookup. Each class derives its family, folder and Twig variable from the short class name. Unregistered subclasses use the nearest registered ancestor.

| Option | Default |
| --- | --- |
| `family` | Kebab-case class name |
| `folder` | Plural family name |
| `variable` | Camel-case class name |
| `identity` | Built-in resolver or `null` |

Entries use the section or nested type. Assets use their kind. Tags and categories use their group. Global sets use their handle.

Override individual properties in `config/weave.php`. The following example assumes a registered calendar element.

```php
<?php
use Example\Calendar\Event;

return [
    'elementTypes' => [
        Event::class => [
            'identity' => static fn(Event $event) => $event->calendar->handle,
        ],
    ],
];
```

A resolver accepts the element and returns a nonempty handle. Set `identity` to `null` to remove a resolver. Classes sharing a family must explicitly agree on family, folder, variable and identity presence.

## Field types

Field classes default to their kebab-case short name. CKEditor maps to `ckeditor`. Ambiguous classes such as a third-party `Field` use handle-only and generic lookup until assigned an alias.

```php
<?php
return [
    'fieldTypes' => [
        \Example\Color\Field::class => 'color-picker',
    ],
];
```

The alias selects `fields/types/color-picker.twig` after more specific candidates. The CSS class remains `field--<layout-handle>`.

## Package registration

Register Yii event listeners before first lookup. All classes below use the `Maduser\Craft\Weave` namespace.

| Event | Registration |
| --- | --- |
| `ElementTypes::EVENT_REGISTER_ELEMENT_TYPES` | `RegisterElementTypesEvent::register($class, $options)` |
| `FieldTypes::EVENT_REGISTER_FIELD_TYPES` | `RegisterFieldTypesEvent::register($fieldClass, $identity)` |

Project options take precedence over package registrations, then built-ins. Element definitions merge by property. Conflicting field aliases at the same priority raise an error.

[Reference](index.md) · [Template lookup](templates.md)
