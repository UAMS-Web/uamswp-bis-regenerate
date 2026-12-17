The plugin publishes a GitHub release for each version, and the release carries an upload ZIP for a site that installs by hand. Sites that deploy a branch through WP Pusher need no ZIP.

## Steps

1. Raise `Version` in the plugin header, and `Stable tag` and the changelog in `readme.txt`. `tests/Unit/PluginHeaderTest.php` fails when the header, `readme.txt` and `composer.json` disagree.
2. Set the last line of `docs/wiki/_Footer.md` to `Written against v1.2.3.`, in the same pull request as step 1 or an earlier one. The footer must be on `main` before the tag, because a wiki published from `main` otherwise names the previous release.
3. Merge to `main`, then publish a GitHub release whose tag is the version (`v1.2.3`).
4. `release.yml` runs the download-archive check, builds `uamswp-bis-regenerate-1.2.3.zip` from the tag with the download keep-list, reads the finished ZIP back to check that it holds only what the plugin runs, and attaches it to the release.

To build the ZIP locally, run `node scripts/build-zip.mjs --version 1.2.3`. It lands in `build/`, which is ignored. The version names the file and nothing else: no file inside the ZIP is edited.

**Note:** sites deploy a branch through WP Pusher, so nothing is built at deploy time and no `dist/` directory is committed. The plugin has no runtime libraries.

## What the ZIP holds

`.gitattributes` is a keep-list: the ZIP, like a GitHub download, holds only `uamswp-bis-regenerate.php`, `uninstall.php`, `includes/` and `LICENSE`, which ships because the GPL asks that recipients get a copy. A new runtime folder needs its `-export-ignore` line in the same change, or the download leaves it out; `node .claude/skills/download-archive-check/check-download-archive.mjs` reports files that should not ship, not a runtime file that is missing.

## Reference

- [Troubleshooting](Troubleshooting.md#fail-files-in-the-download-are-not-what-the-plugin-runs): what the keep-list check prints when the ZIP would hold a file the plugin does not run.
- [Troubleshooting](Troubleshooting.md#no-version-header-in-uamswp-bis-regeneratephp): what the build prints when it cannot read the version.
