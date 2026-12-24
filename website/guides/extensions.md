# Extend Weave

## Element identities

`php craft weave/elements` prints the live definitions. Craft’s registered classes derive a kebab-case family, a plural folder and a camel-case variable. Entries use their section or nested type, assets their kind, tags and categories their group, and global sets their handle. With no identity resolver, `weave.view(user, 'avatar')` tries `users/user--avatar.twig` then `users/user.twig`. Weave never dumps an unknown object.

Provide only the properties that change in `config/weave.php`. Substitute the class and handle lookup from your installed calendar plugin for this illustrative Event type.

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

Package listeners on `ElementTypes::EVENT_REGISTER_ELEMENT_TYPES` call `RegisterElementTypesEvent::register($class, $options)` before the first lookup. Native, package and project definitions merge by property in that order. `family`, `folder` and `variable` override the derived names. `identity` supplies one nonempty handle or is null to remove the resolver. Keep callbacks in PHP. Two classes sharing a family must both declare it explicitly and agree on folder, variable and whether identities exist. A call site cannot override the family. Registered subclasses have their own definitions. Unregistered subclasses use their nearest registered ancestor.

## Field types

Project `fieldTypes` mappings override package registrations, then built-ins. CKEditor is the sole built-in alias. Other classes default to their kebab-case short name. An unregistered class named `Field` or a third-party class sharing a native field name or the CKEditor alias has a null type. Only handle and generic templates participate until an alias is registered. Aliases must be kebab-case. Different classes can share an identity when they expose compatible values.

Replace the example field class with your plugin’s class. Register package aliases in the plugin or module initialization code before Weave first renders a field.

```php
<?php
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

For a project mapping, `'fieldTypes' => [\Example\Color\Field::class => 'color-picker']` selects `fields/types/color-picker.twig` when there is no more specific file. The effective layout handle still supplies the class.

[Field candidates](../../docs/templates.md) · [Settings](../../docs/configuration.md)

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
