The plugin removes an image's cached entries without being able to read the image ID back from them. This page says how it finds them.

The transient key is an md5 of the ID and dimensions, so the ID cannot be read from it. The plugin matches `_transient_image_sizer_%` rows in `wp_options` whose cached URL contains `/bis-images/{ID}/`, and removes each with `delete_transient()`, which also clears the timeout row and any object cache. A failed resize caches an empty URL, which cannot be tied to an ID; the Tools page checkbox clears those site-wide.

A page cache or CDN can keep serving old image URLs until it is purged.

## Reference

- [Decision log](https://github.com/UAMS-Web/uamswp-bis-regenerate/blob/main/docs/DECISIONS.md): why the entries are found through the stored URL.
