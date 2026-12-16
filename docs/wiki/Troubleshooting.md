One entry per symptom, as you meet it: the message or behavior, its cause, and the fix.

- [The image is still old or blank after regenerating it](#the-image-is-still-old-or-blank-after-regenerating-it)
- [Skipped: not an image attachment on this site](#skipped-not-an-image-attachment-on-this-site)
- [You are not allowed to regenerate images](#you-are-not-allowed-to-regenerate-images)
- [Refusing to run: the Integration suite's own Composer setup is not installed](#refusing-to-run-the-integration-suites-own-composer-setup-is-not-installed)
- [Refusing to run: no WordPress at the path](#refusing-to-run-no-wordpress-at-the-path)
- [Refusing to run: WP_TESTS_DB_NAME is the database the install uses](#refusing-to-run-wp_tests_db_name-is-the-database-the-install-uses)
- [FAIL: files in the download are not what the plugin runs](#fail-files-in-the-download-are-not-what-the-plugin-runs)
- [A file the plugin needs is missing after a WP Pusher install](#a-file-the-plugin-needs-is-missing-after-a-wp-pusher-install)
- [No Version header in uamswp-bis-regenerate.php](#no-version-header-in-uamswp-bis-regeneratephp)
- [Fixed](#fixed)

## The image is still old or blank after regenerating it

The notice says the image was regenerated, and a page still shows the old image, or a blank one.

**Cause:** one of three. A page cache or CDN keeps serving the old image URL until it is purged. The image is not resized again until a page that uses it is viewed, so it stays missing until then. Or a resize failed earlier and the theme cached an empty result, which cannot be tied to an attachment ID, so the per-image clear leaves it in place.

**Fix:** purge the page cache or CDN, then view a page that uses the image. For a blank image, tick **Also clear every cached empty result on this site** on **Tools > Better image sizes (Regenerate)** and run it again.

## Skipped: not an image attachment on this site

The notice reads `Skipped <ids>: not an image attachment on this site.`

**Cause:** an ID is not an attachment, is not an image, or belongs to another site of a multisite network. The plugin works on the current site only.

**Fix:** check the ID in the Media Library of the site that holds the image. On a multisite network, switch to that site first.

## You are not allowed to regenerate images

The request ends with `You are not allowed to regenerate images.` (a 403).

**Cause:** the user has neither `manage_options` nor `regenerate_images`, the rule Better Image Sizes uses.

**Fix:** ask an administrator to run it, or to grant the capability.

## Refusing to run: the Integration suite's own Composer setup is not installed

`composer test:integration` stops with:

```text
Refusing to run: the Integration suite's own Composer setup is not installed.
Run `composer setup:integration` (or `composer install` in tests/Integration) first.
```

**Cause:** the integration suite has its own `composer.json` in `tests/Integration/` (PHPUnit 9.6, `wp-phpunit`, the polyfills), separate from the root's Pest setup, and its `vendor/` is missing.

**Fix:** run `composer setup:integration`.

## Refusing to run: no WordPress at the path

`composer test:integration` stops with `Refusing to run: no WordPress at <path>.`

**Cause:** the suite boots a real WordPress. Unset, `WP_TESTS_ABSPATH` points at the install this checkout sits in, five levels up from `tests/Integration/`, and there is none there.

**Fix:** check the plugin out inside a WordPress install (`wp-content/plugins/uamswp-bis-regenerate`), or point `WP_TESTS_ABSPATH` at a core copy, for example one fetched with `wp core download --path=<dir>`.

## Refusing to run: WP_TESTS_DB_NAME is the database the install uses

`composer test:integration` stops with:

```text
Refusing to run: WP_TESTS_DB_NAME is '<name>', the database the
WordPress install at <path> uses. The test installer drops every table it
finds. Point WP_TESTS_DB_NAME at a database you can afford to lose.
```

**Cause:** the test installer drops every table it finds and rebuilds the schema. The bootstrap reads `DB_NAME` from the surrounding install's `wp-config.php` and refuses when the test database is the same one.

**Fix:** set `WP_TESTS_DB_NAME` to a database nothing else uses, and create it first (the default is `bis_regenerate_tests`).

## FAIL: files in the download are not what the plugin runs

`node .claude/skills/download-archive-check/check-download-archive.mjs`, the download-archive check in CI, or `node scripts/build-zip.mjs` ends with a failure naming the offending paths (`not for the download: <path>`).

**Cause:** a keep-list line in `.gitattributes` puts back a path that is configuration, documentation, tests or build tooling, or the first two deny lines (`/* export-ignore` and `/.* export-ignore`) were removed.

**Fix:** remove the offending `-export-ignore` line, or restore the two deny lines at the top of the keep-list.

## A file the plugin needs is missing after a WP Pusher install

The plugin works in development and fails on a site, and the site's copy of the plugin has no file or folder the code loads.

**Cause:** the path is not in the keep-list, so `git archive` leaves it out of the branch download and the release ZIP. The download-archive check reports files that should not ship; it does not report a runtime file that is missing.

**Fix:** add the path's `-export-ignore` line to the keep-list in `.gitattributes`, as `/includes` and `/uninstall.php` have.

## No Version header in uamswp-bis-regenerate.php

`node scripts/build-zip.mjs` stops with `build-zip: No Version header in uamswp-bis-regenerate.php`.

**Cause:** the script names the ZIP from the main file's `Version` header when no `--version` is passed, and the header has no `Version:` line.

**Fix:** restore the `Version:` line in the plugin header. [Cutting a release](Cutting-a-release.md) covers where the number is written.

## Fixed

Problems fixed in a release stay here, with the release that fixed them, instead of being deleted.
