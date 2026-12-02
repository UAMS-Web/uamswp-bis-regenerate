=== UAMSWP BIS Regenerate ===
Contributors: uams
Tags: images, better image sizes, media, cache
Requires at least: 6.8
Tested up to: 7.1
Requires PHP: 8.2
Stable tag: 1.0.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html

Clears the Better Image Sizes files and the uams-2020 theme's cached image_sizer transients for an image, so the image goes back into the resize queue.

== Description ==

Better Image Sizes writes resized copies to `uploads/[sites/N/]bis-images/{ID}/`, and the `uams-2020` theme's `image_sizer()` caches each resized URL in a transient and queues missing sizes for a cron job. Clearing the folder alone leaves the theme serving cached URLs to files that no longer exist. This plugin deletes both, so the image is resized again the next time a page that uses it is viewed.

* **Tools > Regenerate BIS image:** enter one attachment ID or several, separated by commas or spaces.
* **Media Library, list view:** the "Regenerate sizes + cache" row link and bulk action.
* **Attachment details:** a "Regenerate sizes + cache" button.

Users with `manage_options` or `regenerate_images` can run it. It requires the Better Image Sizes plugin.

== Installation ==

1. Install and activate Better Image Sizes.
2. Deploy the plugin folder to `/wp-content/plugins/` and activate it on the Plugins screen.

== Changelog ==

= 1.0.1 =
* No change to what the plugin does. Internal tidying only, so a mutation test run can check the code.

= 1.0.0 =
* First version.
