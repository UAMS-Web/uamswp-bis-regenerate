UAMSWP BIS Regenerate clears the Better Image Sizes files and the `uams-2020` theme's cached `image_sizer` transients for an image, so the image goes back into the resize queue the next time a page that uses it is viewed. It is for administrators and image editors on the UAMS WordPress sites who replaced or fixed an image and still see the old or a blank one.

This wiki holds the long-form documentation: the development and CI reference, how the plugin finds an image's cached entries, how a release is cut, and troubleshooting. The [README](https://github.com/UAMS-Web/uamswp-bis-regenerate#readme) keeps the overview, how to use the plugin, and the development commands.

## Guides

- [Regenerating an image](Regenerating-an-image.md): where to run it, what the notice says, and what to do when the old image still shows.
- [Cutting a release](Cutting-a-release.md): raise the version, publish a release, and get the upload ZIP.

## Troubleshooting

- [Troubleshooting](Troubleshooting.md): one entry per message or behavior, with its cause and fix.

## Reference

- [Continuous integration](Continuous-integration.md): the jobs in `ci.yml`, the shared chain it calls, and the `CI` check.
- [How an image's entries are found](How-an-images-entries-are-found.md): how the plugin matches an image's cached entries, and what it cannot clear.

## Project

- [Project](Project.md): where the plugin is developed, the decision log, and how to report a problem.
