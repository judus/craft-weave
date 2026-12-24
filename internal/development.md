# Developing Weave

Use PHP 8.4 with Craft’s required PHP extensions and PDO MySQL, Composer 2, Bash, OpenSSL and the MariaDB server and client tools on Linux. No running database service or demo checkout is needed.

```sh
composer install
composer check
```

The full check validates both manifests, checks the launcher, runs PSR-12 and PHPStan, then runs all four PHPUnit suites. For focused work use the following commands.

| Command | Scope |
| --- | --- |
| `composer test:unit` | Plugin contracts, no database |
| `composer test:twig` | Real Twig with fixture sources, no Craft application |
| `composer test:integration` | Public Twig API in a two-site Craft project |
| `composer test:lifecycle` | Install, uninstall and reinstall on blank Craft |
| `composer test:craft` | Both Craft suites in one temporary MariaDB instance |

The private Composer project in `tests/craft` enables Craft’s installer and symlinks the checkout. Craft commands install its locked dependencies automatically. On PHP 8.2, after changing the plugin manifest, update the host lock with `composer --working-dir=tests/craft update maduser/craft-weave --no-install`.

Each Craft run starts a socket-only MariaDB server in a private temporary directory. It installs the requested projects with generated credentials and a clean environment. Each test boots in a separate PHP process with fresh storage. Content writes roll back after each test. The lifecycle suite owns a separate database. The launcher removes both sites and the server on exit. Tests never load a developer’s `.env`.

After `composer test:host`, use a PHPUnit filter to run a subset, for example `bash tests/run-craft Integration --filter RenderingTest`.

Run `composer check:distribution` before releasing. Keep Composer’s advisory blocking enabled for both new installations and dependency refreshes.

## Documentation checks

Run `bash tests/run-craft Integration --filter DocumentationTest` after `composer test:host`. The tests verify the six [reference files](../docs/index.md), README, local links, renderer signatures, Twig compilation and PHP syntax. The [website sources](../website/index.md) supply the tutorial, field override and expected hint trace. The ZIP runner makes the website available as a separate test fixture. Only the reference and README ship with the plugin.

Review the four complete walkthroughs with representative content after example changes. Check external links and the published Composer installation separately at release time.
