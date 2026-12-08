=== UAMSWP BIS Regenerate ===
Contributors: uams
Tags: images, better image sizes, media, cache
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.2.2
License: GPL-3.0-or-later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

Clears the Better Image Sizes files and the uams-2020 theme's cached image_sizer transients for an image, so the image goes back into the resize queue.

== Description ==

Better Image Sizes writes resized copies to `uploads/[sites/N/]bis-images/{ID}/`, and the `uams-2020` theme's `image_sizer()` caches each resized URL in a transient and queues missing sizes for a cron job. Clearing the folder alone leaves the theme serving cached URLs to files that no longer exist. This plugin deletes both, so the image is resized again the next time a page that uses it is viewed.

* **Tools > Better image sizes (Regenerate):** listed directly after Better image sizes. Enter one attachment ID or several, separated by commas or spaces.
* **Media Library, list view:** the "Regenerate BIS Images" row link and bulk action. Better Image Sizes' own regenerate link is no longer shown in the Media Library or the attachment details.
* **Edit Media screen:** a "Regenerate BIS Images" button in the Publish box, after "Regenerate Thumbnails" when that plugin is active.
* **Media modal:** the same button, below the image's fields.
* **After Replace Media:** an image replaced with Enable Media Replace ("Upload a new file" or "Remove background") is regenerated automatically.

Users with `manage_options` or `regenerate_images` can run it. It requires the Better Image Sizes plugin.

== Installation ==

1. Install and activate Better Image Sizes.
2. Deploy the plugin folder to `/wp-content/plugins/` and activate it on the Plugins screen.

== Changelog ==

= 1.2.2 =
* Changed: no change to how the plugin runs; the release carries development tooling and test updates only.

= 1.2.1 =
* Changed: the download and the release ZIP include the `LICENSE` file.

= 1.2.0 =
* New: an image is regenerated automatically when Enable Media Replace replaces it, through "Upload a new file" or "Remove background", from the Edit Media screen or the Media Library row. Nothing changes when that plugin is inactive.
* Changed: the result notice names each regenerated image by file name and ID, for example "photo.jpg (ID 12)".
* New: a "Regenerate BIS Images" button in the Publish box of the Edit Media screen, after "Regenerate Thumbnails". The media modal keeps the button without a label or the image ID.
* Changed: Better Image Sizes' own regenerate link is removed from the Media Library and the attachment details, so each image shows one. A request to its old link regenerates the image through this plugin and returns with the result notice.
* Changed: the Media Library row link and bulk action are named "Regenerate BIS Images".
* Changed: the Tools page is now named "Better image sizes (Regenerate)" and is listed directly after "Better image sizes" in the Tools menu. Its address, `tools.php?page=uamswp-bis-regenerate`, is unchanged.

= 1.1.0 =
* New: on a PHP older than 8.2, the plugin shows an admin notice and does not load, instead of stopping with a fatal error.
* The license is now GPL-3.0-or-later (it was GPL-2.0-or-later). The `LICENSE` file and the header carry the new text.
* The plugin header credits UAMS Web Services and names its update and license URIs. The README lists the developers.
* Internal tidying so mutation tests can check the code. No other change to what the plugin does.

= 1.0.0 =
* First version.
