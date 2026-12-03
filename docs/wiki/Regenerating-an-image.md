Use this page when an image was replaced or fixed and a page still shows the old image or a blank one. Regenerating deletes the image's Better Image Sizes files and the cached `image_sizer` entries, so the image goes back into the resize queue and is resized the next time a page that uses it is viewed.

Users with `manage_options` or `regenerate_images` can regenerate. Only image attachments are regenerated: any other ID is skipped.

## Where to run it

Each of these does the same thing for the image or images it names.

| Place | Use it for |
| --- | --- |
| **Tools > Better image sizes (Regenerate)** | An image you know by ID, several images at once, or clearing failed resizes site-wide. |
| **Media Library, list view** (`/wp-admin/upload.php`) | One image: the "Regenerate BIS Images" link in its row. Several: tick them and choose "Regenerate BIS Images" in the bulk actions. This is the only regenerate link in the row: Better Image Sizes' own is removed. |
| **Edit Media screen** (`/wp-admin/post.php?post=<ID>&action=edit`) | The image you have open: the "Regenerate BIS Images" button in the Publish box, after "Regenerate Thumbnails" when that plugin is active. |
| **Media modal** | The same button, below the image's fields. |

The page is in the Tools menu, directly after **Better image sizes**. Enter one attachment ID or several, separated by commas or spaces, then choose **Regenerate**. The ID is in the address of the edit screen (`post.php?post=<ID>&action=edit`) and in the attachment details.

## Failed resizes

An image that failed to resize is cached as an empty result, which is why a page shows it blank. An empty result cannot be tied to an ID, so it cannot be cleared by regenerating one image. The Tools page has a checkbox, **Also clear every cached empty result on this site**: tick it and run the page to clear every empty result on the site. Use it for a blank image whose ID does not clear it, and expect it to touch images other than the one you are working on.

## What the result says

After a run the screen you started from shows a notice:

- `Regenerated 12, 15: removed 2 folder(s) and 9 cached entries. They will be queued again on the next page view.` names the images that were regenerated and how much was cleared. A folder count of 0 is normal for an image Better Image Sizes had not resized yet.
- `Cleared 4 cached empty result(s).` appears when the checkbox was ticked.
- `Skipped 99: not an image attachment on this site.` names IDs that were not regenerated: a document, a post, or an ID from another site.
- `No attachment IDs were given.` appears when the Tools page was submitted with nothing in the ID box.

## On a multisite network

The plugin acts on the current site only. Each site keeps its own uploads folder and its own cache, so an ID is looked up on the site whose admin you are in. Regenerate an image from the site that owns it.

## When the old image still shows

The plugin clears the WordPress side. A page cache or a CDN can keep serving the old image address until it is purged: purge it, then view a page that uses the image. The [Troubleshooting](Troubleshooting.md) page lists this and the other cases. [How an image's entries are found](How-an-images-entries-are-found.md) explains what is cleared and what cannot be.

## Done for you

A request to Better Image Sizes' old regenerate link, such as an old bookmark, runs the same regenerate and returns with the notice. The plugin also clears an image's cached entries when the attachment is deleted.
