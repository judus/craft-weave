# Craft 5 architecture and developer experience review

Scope covers the local plugin after the private Twig directory rename, the two review fixes and the 5.12.8 dependency update. The [submission checklist](submission.md) tracks remaining decisions.

## Findings and corrections

1. **Published field partials were ignored.** On a new project, changing the published `fields/_scalar.twig` had no effect on a plain text field. Twelve field templates extended explicit bundled files. They now resolve `_scalar`, `_choice`, `_choices` and `_titles` through the active renderer. `StockFieldsTest` covers all twelve lookups. The independent site also verified a child extending its published parent.
2. **Twig silently changed identities.** Passing `true` selected the same variant as the string `'1'`. Twig could also turn an integer into a cache key variant. Public renderer methods now pass the original value to `PresentationName`, which enforces string or null before normalization. The documented PHP call contract remains string or null. `VariantTest` and `CacheTest` cover all six calls. The independent `view: true` collection option still selects native rendering.
3. **The installation path and cache key were hard to discover.** The reference now explains installation, initial lookup order, source registration, shared field partials, fragment ownership and key scope.

## Architectural assessment

- Keep the separation between Craft element discovery, presentation identity and Twig resolution. Specificity precedes theme order. A generic winning template retains the requested class. A second rendering engine would add work without solving a Craft 5 problem.
- Keep source registration explicit and private. Publishing copies files once. A project must reconcile any old copies itself. A project that wants one override should create just that file. Publishing every file into a child can shadow later edits to the parent.
- Keep the current render stack and batch boundary. Only successful lookup decisions are reused. Element and field owners participate in native dependency collection. Callers own cache scope, query membership and personalised content.
- Keep the entry point and the field selection contract explicit. A missing Content tab is an error. Layout tabs alone cannot provide access control. A missing native teaser can render the full entry. Verify the actual rendered field set for every public variant.
- **Upgrade risk.** `SiteTwig` reflects Craft’s private `_siteTwig` to attach the loader when a mutable environment already exists. `SourceVisitor` depends on Twig’s expression nodes. Repeat the early initialization, environment recreation, control panel and inherited template tests when upgrading either dependency. No replacement abstraction is justified by this run.

## Verification evidence

- The three Composer locks resolve Craft 5.12.8, Twig 3.32.1, Yii 2.0.56 and PKI Framework 1.7.0. Online Composer audits reported zero advisories at verification time. The plugin ZIP excludes lockfiles.
- PHP 8.4 passed PSR-12, PHPStan, 98 unit tests, 3 Twig tests and 151 Craft integration and lifecycle tests. The locked archive and clean minimum and newest Craft 5 resolutions each passed the same 151 tests. Both clean resolutions selected 5.12.8.
- The installed ZIP also passed the same 151 tests on local PHP 8.2.36, 8.3.37 and 8.5.13. PHP 8.3 and 8.5 used matching bcmath extensions extracted only for the test. The PHP 8.4 run used 8.4.28. Hosted CI remains unverified.
- The demo passed `composer check` and `composer proof`. Ordinary and eager-loaded Showcase markup matched. Home, Showcase, linked CSS and the cover image returned HTTP 200.
- The distribution command now checks minimum and fresh resolutions and both repository locks before strict manifest validation. The full check passed after adding the Craft License. The archive includes the root license, and each resource publish command copies the notice into the target directory. The licensed build passed all 151 Craft tests with 931 assertions on PHP 8.4 in each of the four runs. The independent demo is intentionally outside this command.
- Packagist warned about the local Composer 2.9.5 executable. Use an up-to-date Composer for release verification. The machine installation was left alone.

## Independent installation

A disposable `craftcms/craft` starter used a private MariaDB socket and loopback HTTP. Composer read the unpublished ZIP through a temporary package repository. No source symlink, existing project configuration, demo seed, theme or database was reused. Give each rebuild a unique archive URL and checksum. Reusing a local URL returned stale package contents during the first retest. After reinstalling, all 44 published Twig files matched the corrected archive byte for byte.

The Journal channel had two editions, public headline and synopsis fields, and a separate editorial tab. A routed template using `weave.view(entry)` rendered escaped text without configuration. Publishing both resources and building the two Vite CSS entries succeeded. A second publish refused to overwrite local changes.

The Night child extended Press. A named collection rendered both entries with the requested class. A native cache fragment reused its stamp on a warm request and changed after saving the entry. Private template URLs returned 404. Production output omitted development hints. In a headless browser, the editor changed a headline in Live Preview while an anonymous request retained the published headline. Neither response exposed the editorial note. The test project was disposable.

## Public documentation

The ZIP includes the README and six Markdown reference files. It excludes `internal/` and `website/`. The [documentation checks](development.md) run against both the working tree and the installed archive.

During the documentation review a disposable Craft 5 web application with sample data rendered all four [worked examples](../website/index.md), including the compact person override, nested service cards, Craft pagination with project teasers, and the parent and child stylesheet links. Additional renders covered field ordering, page and teaser caches, theme scope, a gallery and responsive image sources. The third-party class names in the extension reference are illustrative. Verify public package resolution and GitHub links at publication.

A clean Craft 5.12.8 project also passed both README commands with a temporary Composer package repository pointing at the local ZIP. The test supplied a version only in its disposable repository metadata. The installed plugin reported `default -> weave`, listed native element families, included the original tutorial before the website split and excluded `internal/`. No tag or public package was created.
