# UAMSWP BIS Regenerate

Regenerates [Better Image Sizes](https://wordpress.org/plugins/better-image-sizes/) output for one image.

Better Image Sizes writes resized copies to `uploads/[sites/N/]bis-images/{ID}/`, and the `uams-2020` theme's `image_sizer()` caches each resized URL in a transient (`image_sizer_{md5}`) and queues missing sizes for a cron job. Clearing the folder alone leaves the theme serving cached URLs to files that no longer exist. This plugin deletes both, so the image goes back into the resize queue the next time a page that uses it is viewed.

## Use

- **Tools > Better image sizes (Regenerate):** listed directly after Better image sizes. Enter one attachment ID or several, separated by commas or spaces. A checkbox also clears every cached empty result on the site (resizes that failed and are being served blank).
- **Media Library, list view:** the "Regenerate BIS Images" row link, and the same bulk action. Better Image Sizes' own regenerate link is no longer shown there or in the attachment details.
- **Edit Media screen:** a "Regenerate BIS Images" button in the Publish box, directly after "Regenerate Thumbnails" when that plugin is active.
- **Media modal:** the same button, below the image's fields.

When Enable Media Replace replaces an image, through "Upload a new file" or "Remove background", from the Replace Media panel on the Edit Media screen or from the asset's row in the Media Library, the image is regenerated as soon as the replacement finishes, with no further click. Without that plugin nothing changes.

A request to Better Image Sizes' old regenerate link (an old bookmark, or a link another plugin builds) runs the same regenerate and returns with the result notice. An attachment's cached entries are also cleared when it is deleted.

Users with `manage_options` or `regenerate_images` can run it, the same rule Better Image Sizes uses. It works on the current site of a multisite network.

A walkthrough, with what each result notice means and what to do when the old image still shows, is on the wiki: [Regenerating an image](https://github.com/UAMS-Web/uamswp-bis-regenerate/wiki/Regenerating-an-image).

How the plugin finds an image's cached entries, and why a page cache or CDN can keep serving old URLs, is on the wiki: [How an image's entries are found](https://github.com/UAMS-Web/uamswp-bis-regenerate/wiki/How-an-images-entries-are-found).

## Development

Requires PHP 8.4 for development (`config.platform.php` is 8.4.27); the plugin itself supports PHP 8.2 and later.

```bash
composer install
composer setup:integration       # the Integration suite's own Composer setup (PHPUnit 9.6, wp-phpunit)

composer test:unit               # Pest 5 + Brain Monkey, no WordPress
composer test:pint               # formatting
composer test:refactor           # Rector dry run
composer stan                    # PHPStan, level max
composer test:phpcs              # WordPressCS security sniffs
```

The Integration suite boots a real WordPress through `wp-phpunit` against a database it **drops and rebuilds on every run**. Create one that nothing else uses:

```bash
mysql -u root -e 'CREATE DATABASE bis_regenerate_tests'
```

With this checkout inside a WordPress install (`wp-content/plugins/uamswp-bis-regenerate/`), the suite uses that install's core:

```bash
composer test:integration
WP_MULTISITE=1 composer test:integration
```

Anywhere else, point `WP_TESTS_ABSPATH` at a core copy. `WP_TESTS_DB_NAME`, `WP_TESTS_DB_USER`, `WP_TESTS_DB_PASSWORD` and `WP_TESTS_DB_HOST` override the defaults in `tests/Integration/wp-tests-config.php`. The bootstrap refuses to run when the test database is the one the surrounding install uses.

## CI and packaging

The checks that run on every pull request are on the wiki under [Continuous integration](https://github.com/UAMS-Web/uamswp-bis-regenerate/wiki/Continuous-integration). The download keep-list and the release ZIP are under [Cutting a release](https://github.com/UAMS-Web/uamswp-bis-regenerate/wiki/Cutting-a-release).

## Credits

Developed and maintained by UAMS Web Services.

Developers:

- Josh Daugherty
- Todd McKee
