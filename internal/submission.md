# Weave · Craft 5 submission checklist

The technical review covers the local Craft 5 package. Pricing is agreed locally. Public hosting, release and Store submission are still pending. Record evidence here when a gate changes.

## 1. Technical verification

- [x] Raise the Craft minimum to 5.12.8. Refresh and audit the plugin, isolated Craft host and demo locks.
- [x] Review architecture and developer experience. Reproduce and fix theme partial lookup and Twig variant coercion.
- [x] Verify the working tree and installed ZIP, including clean minimum and latest Craft 5 resolutions.
- [x] Verify the installed ZIP locally on PHP 8.2, 8.3, 8.4 and 8.5.
- [x] Verify the existing demo, eager loading, inherited styles, responsive image and production rendering.
- [x] Build an independent site from a stock Craft starter and the distribution ZIP. Exercise the control panel and Live Preview with a cached page.
- [x] Pass `composer check:distribution` end to end, including strict Composer validation.

See the [review and test evidence](release-review.md). Repeat verification after finalizing release metadata.

## 2. Distribution preparation

- [x] Choose the [Craft License](../LICENSE.md) for the entire package. One edition includes every feature. Each production project costs $29 USD with one year of updates included. Additional years of updates are optional at $9 USD each.
- [x] Add `LICENSE.md` and declare `proprietary` in Composer. Refresh both path package locks and verify the archive and published license notices.
- [x] Set the Composer author to Julien Duseyau. Use the personal GitHub repository `judus/craft-weave` for the homepage, source, README and GitHub Issues. Keep the package name `maduser/craft-weave`.
- [x] Keep the [original icon](../src/icon.svg) after reviewing it at 20–64 px and with the Craft license badge.
- [x] Prepare the public [README](../README.md), the [six-file reference](../docs/index.md) and the separate [website material](../website/index.md). Verify the local package, tutorial, examples and links.
- [x] Prepare the [Store description, keywords and categories](plugin-store.md).
- [ ] Create `CHANGELOG.md` last, before tagging the first release.

## 3. Actual publication

- [ ] Create the public repository `judus/craft-weave` on the personal GitHub account. Enable Issues and verify the homepage, source, README and issue links as a signed-out visitor.
- [ ] Verify GitHub Actions across PHP 8.2–8.5 and inspect the actual GitHub archive.
- [ ] Register `maduser/craft-weave` on Packagist and verify automatic updates. This is a project choice and optional for the Store.
- [ ] Set up the Craft Console organization and GitHub integration.
- [ ] Register Weave in Craft Console and enter the agreed purchase and renewal prices.
- [ ] Tag the first release. Run the README installation commands against the published package in a clean Craft project and verify the first page.
- [ ] Submit for approval.

Check the [Craft 5 publishing guide](https://craftcms.com/docs/5.x/extend/plugin-store) before submission.
