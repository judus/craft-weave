# Weave

A convention-based renderer for Craft CMS 5.12+. Development starts with plain text fields. This checkout is a local development version. No public release or distribution license has been selected.

## Try it

In the sibling `weave-demo` project, open the Home single. The project overrides the heading and Weave supplies the introduction template. The editor note belongs to the Internal tab.

```twig
{{ weave.fields(entry) }}
{{ weave.fields(entry, { only: ['introText', 'heading'] }) }}
{{ weave.fields(entry, { tab: 'Content', without: ['heading'] }) }}
{{ weave.field(entry, 'heading') }}
```

Automatic rendering reads the configured tab in layout order, even on a single-tab layout. The default name is `Content`. An explicit `only` or single field is a deliberate selection across tabs. Pass a tab to constrain the selection. An empty list renders nothing. A missing field or tab raises an exception before rendering. Fields considered empty by Craft are omitted.

Only explicitly call these helpers on content intended for display. A Craft layout tab is an authoring convention, not an access control mechanism. Keep hidden or internal values off the public tab.

## Templates

For a plain text field named `introText`, Weave checks these paths in order.

1. `fields/field--plain-text--intro-text.twig`
2. `fields/field--intro-text.twig`
3. `fields/field--plain-text.twig`
4. `fields/field.twig`

For each candidate it checks the project, ordered shared roots, then bundled templates. Templates receive `element`, `field`, `value` and the kebab-case handle `name`. Preserve the class `field--{{ name }}` and escape text. Unsupported types require an explicit template.

Configure optional shared libraries in the host’s `config/weave.php`. For example, with a Composer-installed template package under the standard vendor directory, use the package directory as a root.

```php
return [
    'contentTab' => 'Content',
    'templateRoots' => [
        'studio' => CRAFT_VENDOR_PATH . '/example/weave-studio/templates',
    ],
];
```

Use `_studio/...` for explicit access to that root and `_weave/...` for defaults. Weave requires a real directory for each configured root.

## Development

Use PHP 8.4 with the committed development lockfile. In this directory run `composer install`, then `composer check` for Composer validation, PSR-12, PHPStan and PHPUnit. Tests need no project database. In the sibling demo, `composer check` adds Craft integration coverage.

The library checkout disables Craft's installer for itself. The host project enables the installer and symlinks this package. The initial scope covers fields. Blocks, collections, entry views, assets and developer hints remain future work.

The local lockfile includes Yii 2.0.55 as required by Craft 5.12.6. Check `composer audit --locked` before considering any deployment. No project-wide security exceptions are configured.
