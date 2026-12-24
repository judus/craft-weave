# Weave agent handoff

This is the plugin repository. Its sibling `weave-demo` is a separate, optional proof of concept. Both are local Git repositories on main. Read the working trees before starting. The owner deferred release, public repositories and Store submission. The demo is outside the distribution. Keep the compact technical reference in README.md and docs/. The long-form material for weave.maduser.net lives in website/ and links to that reference. Exclude website/ from the package. Keep process notes, Store copy and submission evidence in internal/, outside the distribution.

## Design principle — work backwards from the DOM

The browser’s DOM is an index into the source code. A developer inheriting an unfamiliar site should be able to inspect a class and predict where to look for the markup and styles. Read [the design philosophy](website/philosophy.md) before changing presentation identity, template resolution or stock markup.

- Preserve the most specific requested identity through fallback and theme inheritance. For `block--person--compact`, the lookup starts with that stem, then `block--person`, then `block`. Even the generic template emits `block--person--compact`. Keep each family’s own resolution rules, including native variant fallback and handle-based field classes.
- Use the generated class first on the element carrying the presentation. Append project classes after it. Themes use prefix selectors such as `[class^="field--"]`. Avoid generating a stack of ancestor classes. Keep deliberate wrapper-free output and empty suppression intact.
- Twig selects a template. CSS composes matching rules through the cascade. Matching stylesheet paths are a theme convention. Keep CSS tooling and loading in the project.
- Preserve independently named templates when they make changes easier to locate or allow designs to diverge. Share an implementation when the design decision is shared. Identical markup alone is insufficient reason to merge templates.
- Review new conventions from DevTools back to source. Verify fallback renders the requested class and a more specific override can change markup without renaming the CSS selector.

## Local verification

- Run `composer install` and `composer check` on PHP 8.4 with the extensions and local MariaDB tools listed in [development](internal/development.md). The root lock is for tooling. The isolated Craft host uses PHPUnit 11 and a separate lock resolved for PHP 8.2. Keep its dependency graph compatible with 8.2 when refreshing it.
- `composer check` covers manifests, shell syntax, coding standards, PHPStan, unit and Twig tests, isolated integration and lifecycle tests, and a second run of the two Craft suites from an installed ZIP. Count the second run separately. Each Craft run starts its own socket-only MariaDB instance and generates credentials. Never point the runner at a project database. The schema placeholder in project.yaml belongs to the disposable new installation and is filled once before install.
- For a focused test run `composer test:host` then `bash tests/run-craft Integration --filter RenderingTest`. The suite boots an isolated console application per test with site Twig. Saved drafts and two locales are covered. Browser preview tokens and control panel interaction need separate acceptance checks.
- `composer test:package` works without the sibling project or root dev dependencies. It exports the working tree with a temporary Git index and object directory, checks the ZIP contents, installs the ZIP through Composer and runs the same Craft suites. The lock supplies all dependencies except Weave. The temporary offline repository cannot provide advisory data. Run the online checks separately.
- `composer profile` uses 1, 25 and 100 distinct in-memory entries. Compare medians and output hashes on the same host. The session SELECT counter excludes fixture construction and warmup. No elapsed-time threshold belongs in CI.
- The read-only GitHub Actions workflow checks the locked archive on PHP 8.2 through 8.5. Manual and weekly runs also try the declared Craft floor and the newest resolvable Craft 5 and audit the runtime lock. It never publishes. Verify the first hosted run separately.

## Ownership and invariants

- Settings validates input before assignment. Sources owns source order and the private template roots. The active theme comes from the scoped renderer, including cross-site rendering. A shared library and an inherited theme have different lookup rules.
- SiteTwig couples registration and loader attachment. Its reflection of Craft's existing site Twig environment is version-sensitive. Run the earlier-initialization, recreation and control panel tests on Craft upgrades.
- TemplateName owns explicit `@weave/source/path.twig` names. Renderer.template accepts an extensionless logical path. A private miss must stay private. Presentation controls candidate specificity and CSS identity. Templates resolves candidates before source order and retains the same result for hints.
- Cache only successful template decisions for the outer render batch. Source order, the full candidate list and the parent starting offset are significant. Never cache rendered content, field visibility, query results or errors. RenderRequest and RenderStack own cycle detection. Keep exception cleanup and mixed-theme tests.
- Validate variants before touching iterable input. A null optional value yields empty output. Item templates own whether their body has content. Collection wrappers receive nonempty rendered items. Render only escaped titles for Entries, Tags and Categories. Keep asset transforms in themes. The CKEditor template uses its native markup without a hard dependency.
- The seeded demo proves ordinary and eager-loaded rendering. Preserve project ownership of queries. Banshee is an optional independent consumer. Production data and external backups are unnecessary for this suite.

## Field selection

`FieldSelection` validates the whole request before rendering. Keep one strict `contentTab` for automatic selection. `tabs` is an ordered list of stored tab names. `only` sets field order and can cross tabs unless explicitly scoped. `without` applies last. The demo checks explicit selection separately from its public pages. Never infer publication from editor visibility or special-case metadata handles.

## Stock templates

Keep the reserved source in `themes/weave/`. Its private Twig files in `twig/` work independently of the optional `frontend/css/` example. Use plain selectors and import variables, base and layout before presentation families and variants. Keep `critical.css` separate and reuse the same source files. Projects decide what to publish and load.

Use a project theme directly over Weave by default. An optional base theme is an inherited source using `extends`. Keep layout semantics and reusable components in themes. Built-in structural wrappers are flat classed divs. Resolve field wrappers with `weave.template('fields/_base')` so a theme can replace them. The generic field template never prints the value, including for Users, Addresses and JSON. With dev hints it identifies the missing renderer. Preserve handle overrides for ambiguous classes. Never mask errors in chosen templates. Keep the unwrapped Matrix stream, strict explicit paths and empty item suppression. Exercise both direct and inherited use in the isolated Craft suite.

`weave/publish/twig` and `weave/publish/frontend` copy private resources to local, optionally unregistered themes. Keep publication independent of source registration, npm and deployment. Preserve no-overwrite checks and the installed ZIP coverage in `PublishTest`. The demo owns its copies after publishing.

## Responsive images

Keep preset selection explicit. `ImagePresets` reads trusted source-root `images.php` files in active theme order, on first use and shares them across scoped renderers. `ImagePreset` validates each whole definition. Never merge a parent preset or inherit transform properties across media queries. `Images` prepares attributes for one image using Craft and registers the native cache dependency. Themes control asset selection, variants, alt text, loading and markup through Twig. The stock partial is `assets/_picture.twig`. Exercise `ImageTest` for resolution, rendering, invalid input and cache invalidation.

## Element views and collections

- See `internal/rendering-plan.md` and the [Twig reference](docs/rendering.md). `ElementTypes` lazily combines Craft discovery, package events and project options. Inspect with `php craft weave/elements`. Keep native identity in the registry, structural roles in the renderer and specificity in `Presentation`.
- Use `weave.view` for one or many elements, including assets. Select the first in the caller. A missing native variant can fall through to the base template. `weave.block` and `weave.blocks` use the effective entry type.
- `weave.items(rows, fieldOrName, variant, view: false)` resolves bespoke cards. Only entries with a real field can use the generic card. `true` or a variant string delegates to native rendering independently of the wrapper. Use `item` in stock templates so variable overrides keep working. Wrappers get nonempty markup. Keep ordered membership, mode, field instance and theme in cycle checks.
- Regression targets include `CollectionsTest`, `ElementTypesTest`, `DiagnosticsTest` and `CacheTest`. Hints must add no text or whitespace. Suppress diagnostics inside Craft cache collection. Missing templates, deliberately empty output and errors in selected templates are separate cases.

## Distribution boundary

Track remaining steps in [the submission checklist](internal/submission.md). Run `composer check:distribution` for the local gate, minimum and fresh package resolution, runtime audits of both locks and strict manifest validation. It stops on first failure. For independent evidence run `composer check:fresh`, `bash tests/run-package minimum`, `composer audit --locked --no-dev` and `composer validate --strict`. These depend on live package metadata. A timeout or failed audit is inconclusive. Keep Composer's advisory policy enabled.

The Craft floor is 5.12.8. Refresh the root, isolated host and demo locks together and audit each one. Resolve the host lock with PHP 8.2. The local fixture has its own manifest and license.

Use the standard Craft license for the entire package and a single edition with all features. Keep pricing in the submission checklist. Verify the license file, manifest, attribution, support and issue links, changelog and listing details against the actual repository. Verify a hosted CI run and the real distribution ZIP before tagging. The package has no hardcoded release version. Keep release and submission separate from verification.

## Native Craft template caches

- Projects own Twig `{% cache %}` boundaries, conditions, expiration and key variation. Weave reports rendered elements and field owners, including empty selections, to Craft's active dependency collector. Craft owns storage, invalidation and nested dependency propagation. A warm ancestor skips its entire body. Clear old template fragments once when adopting dependency tracking, since previously stored fragments can lack tags.
- `weave.cacheKey(element, variant = null, scope = 'view')` returns a deterministic string for a saved element. Use the same scoped renderer and variant for the key and the render. The active theme, element class, element ID, element site, normalized variant and exact scope distinguish keys. Use a distinct scope for different output, e.g. `weave.cacheKey(card, 'featured', 'item--services')`. Keys do not register dependencies or infer field selection, query parameters, permissions or template changes.
- Keep relation membership and ordering visible to Craft. Evaluate the query or access the owning field inside the cached body. A detached list only exposes existing members. It cannot identify its original owner or future additions. A cache key by itself never supplies this dependency.
- The isolated console suite uses real `{% cache globally %}` fragments. Run `bash tests/run-craft Integration --filter 'CacheTest|NativeAssetCache'` after `composer test:host`. Use stamps or templates with no subject reads when testing hits. Reading `card.id` inside the cached body already registers the element in Twig and can mask a regression.
