UAMSWP BIS Regenerate clears the Better Image Sizes files and the `uams-2020` theme's cached `image_sizer` transients for an image, so the image goes back into the resize queue the next time a page that uses it is viewed. It is for administrators and image editors on the UAMS WordPress sites who replaced or fixed an image and still see the old or a blank one.

This wiki holds the long-form documentation: the development and CI reference, how a release is cut, and troubleshooting. The [README](https://github.com/UAMS-Web/uamswp-bis-regenerate#readme) keeps the overview, how the plugin finds an image's cached entries, and the development commands.

## Guides

- [Cutting a release](Cutting-a-release.md): raise the version, publish a release, and get the upload ZIP.

## Troubleshooting

- [Troubleshooting](Troubleshooting.md): one entry per message or behavior, with its cause and fix.

## Reference

- [Continuous integration](Continuous-integration.md): the jobs in `ci.yml`, the shared chain it calls, and the `CI` check.

## Project

- [Project](Project.md): where the plugin is developed, the decision log, and how to report a problem.
