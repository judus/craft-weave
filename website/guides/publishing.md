# Console commands

Run these from the Craft project root after installing Weave.

| Command | Use |
| --- | --- |
| `php craft weave/themes` | See active lookup orders and discover other local source folders. Discovery leaves registration unchanged |
| `php craft weave/elements` | See registered element classes, families, folders and Twig variables |
| `php craft weave/publish/twig forest` | Copy stock Twig into `themes/forest/twig/` |
| `php craft weave/publish/frontend forest` | Copy the optional starter into `themes/forest/frontend/` |

## When to publish

For one override, create that file directly. Publishing a full tree puts all those files ahead of inherited templates of the same name. The project maintains its copies through upgrades. Remove copies that should come from a parent again.

Each publish command works independently and includes `WEAVE-LICENSE.md`. Use a lowercase kebab-case theme handle other than `weave`. Existing destination files or symlinks along the destination path stop the command before copying. Register the source separately in [configuration](../../docs/configuration.md).

## Optional frontend starter

After publishing the frontend, you can run `npm install` and `npm run dev` from its directory. `npm run build` produces `dist/assets/` and a private `dist/.vite/manifest.json`. Your project connects the development server or serves the built assets. Weave never starts Node or inserts stylesheet tags.

The example uses plain CSS and import order. `css/main.css` loads variables, base rules, layout and component files. `css/critical.css` is a separate example for inlining selected rules after resolving imports. You can use your own frontend throughout. The starter may change or be removed independently of the Twig API.

[Documentation](../index.md) · [Twig reference](../../docs/rendering.md)
