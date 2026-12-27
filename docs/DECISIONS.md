# Decision log

The canonical record of why the plugin is the way it is: the reasoning and the rejected alternatives behind decisions that have closed. It guards against silently reopening a settled decision.

**Consult it before acting.** Before proposing a change, reopening a question or picking an approach, check here first. The path under consideration may already be a decided-and-recorded one, or an explicitly rejected one. If it is, follow the record, or make the case to revisit it.

**When a decision closes, record the verdict in both places.** Capture the what, the why and the rejected alternatives here (the cross-ticket index) and in the GitHub issue's `## Decision` section (the per-ticket record), keeping the two consistent. The issue tracker stays the system of record for a single ticket's status.

## How to add an entry

Entries run oldest first, one per closed decision, so a new entry is appended to the end of the file. Keep it terse; the companion or the issue carries the depth.

Every entry heading is `## YYYY-MM-DD`, a space, and a short title. Leave exactly one blank line above each heading. The check (`decision-log` skill) fails on a heading dated earlier than the one before it, and on a heading that sits directly under the previous line.

```markdown
## YYYY-MM-DD <short decision title> (<#issue or area>)

**Decision.** <what was decided, in a sentence or two>

**Why.** <the reasoning that settled it>

**Rejected.** <the alternatives considered, and why each lost>

**Companion.** <link to the docs/ companion or the GitHub issue holding the full reasoning>
```

## 2026-11-24 An image's cached entries are found through the stored URL (area: regeneration)

**Decision.** The plugin finds an image's `image_sizer_*` transients by matching the `_transient_image_sizer_%` rows in `wp_options` whose cached value contains `/bis-images/{ID}/`, and deletes each with `delete_transient()`. A cached empty result cannot be tied to an ID, so clearing those is an opt-in checkbox on the Tools page that acts site-wide.

**Why.** The transient key is an md5 of the ID and the dimensions, so the ID cannot be read back from it. `delete_transient()` also clears the timeout row and any object cache entry.

**Rejected.** Clearing every `image_sizer_*` transient for each image, which would send every other image back into the queue. Deleting option rows directly, which leaves the object cache holding the old value.

**Companion.** https://github.com/UAMS-Web/uamswp-bis-regenerate#how-an-images-entries-are-found

## 2026-11-24 Anyone Better Image Sizes lets regenerate may regenerate here (area: access)

**Decision.** The plugin allows a user with `manage_options` or `regenerate_images`, the same rule Better Image Sizes uses, and adds no capability of its own.

**Why.** The two plugins clear the same files, so one rule keeps a user from being allowed in one and refused in the other.

**Rejected.** A capability of the plugin's own, which an administrator would have to grant separately.

**Companion.** https://github.com/UAMS-Web/uamswp-bis-regenerate/blob/main/includes/class-uamswp-bis-regenerate.php

## 2026-11-24 Two test suites, in separate processes (area: tests)

**Decision.** The Unit suite runs on Pest 5 with Brain Monkey and needs no WordPress or database. The Integration suite runs on PHPUnit 9.6 through `wp-phpunit` against a real WordPress and a database it drops and rebuilds on every run, with its own Composer setup in `tests/Integration/`. `composer test` runs each in its own process. The development PHP is 8.4 (`config.platform.php`) while the plugin supports 8.2 and later, which the floor-lint job checks.

**Why.** WordPress' test suite supports PHPUnit 9 only, and the root runs Pest 5 on PHPUnit 13, so one Composer setup cannot hold both. Keeping WordPress out of the Unit suite keeps it fast and stops a test from depending on a database.

**Rejected.** One suite on PHPUnit 9.6, which gives up Pest 5. Mocking all of WordPress, which would not exercise the options table, the object cache or multisite.

**Companion.** https://github.com/UAMS-Web/uamswp-bis-regenerate/blob/main/tests/Integration/composer.json

## 2026-12-01 The standalone CI is replaced by a call to the shared chain (#6)

**Decision.** `ci.yml` calls `UAMS-Web/uams-ci-workflows` at a release tag with the WordPress plugin inputs (Linux only, floor lint on PHP 8.2, the download-archive check, phpcs, `composer test:unit`) and mutation testing off. The `integration` job stays beside the call, a `spell` job joins it, and `CI` needs all three. `composer stan` installs the Integration setup itself, because the chain's PHPStan job runs only `composer stan`.

**Why.** The standalone copy of the chain's jobs existed because this repository was not yet a sync target; once the sync delivered the scripts the chain runs, one shared definition replaced the copy that would drift. The integration matrix needs a MySQL service and a WordPress download that the chain does not carry.

**Rejected.** Keeping the standalone jobs, which duplicate the chain. Moving `integration` into the chain, which has no such job. Turning mutation testing on now, which waits for the test coverage work.

**Companion.** https://github.com/UAMS-Web/uamswp-bis-regenerate/issues/6

## 2026-12-01 The license is GPLv2 or later, and the plugin removes nothing on uninstall (#1)

**Decision.** `LICENSE` holds the GPL-2.0-or-later text, matching the plugin header and `composer.json`, not the GPLv3 text the plugin template carries. `uninstall.php` exits unless `WP_UNINSTALL_PLUGIN` is defined and deletes nothing, because the plugin stores no options, post meta, scheduled events or transients of its own.

**Why.** The header and `composer.json` already declare GPL-2.0-or-later. The `image_sizer_*` transients and the `bis-images` folders the plugin clears belong to the theme and Better Image Sizes, which keep managing them after the plugin is gone.

**Rejected.** Copying the template's GPLv3 `LICENSE`, which would contradict the header. Deleting the transients on uninstall, which would clear entries the plugin does not own.

**Companion.** https://github.com/UAMS-Web/uamswp-bis-regenerate/issues/1

## 2026-12-01 A release builds its ZIP when the release is published (#3)

**Decision.** `release.yml` runs when a GitHub release is published, builds the ZIP from the tag with `scripts/build-zip.mjs`, and attaches it to that release. The script reads the finished ZIP back and fails when it holds a path the plugin does not run. The version names the file and nothing inside it.

**Why.** The upload step needs a release to attach to, and a bare tag push has none. Reading the ZIP back checks the artifact itself, not only the archive the keep-list describes.

**Rejected.** Triggering on a `v*` tag push, which has no release to upload to. Stamping the version into files, which would make the ZIP differ from the tagged commit.

**Companion.** https://github.com/UAMS-Web/uamswp-bis-regenerate/issues/3

## 2026-12-01 The default branch takes its rules from the organization rulesets, not a repository ruleset (#16)

**Decision.** The shared settings script set the repository properties `ruleset_family` to `base` and `required_checks` to `pr-body` and `ci-aggregate`, and enabled Dependabot security updates. The organization rulesets now supply `deletion`, `non_fast_forward`, `pull_request` and the three required checks (`CI`, `Attribution footer`, `Closing keywords`). The repository's own ruleset, "main: pull request and CI required", which repeated those rules with the single check `CI`, was deleted once the effective rules read back correctly from the organization rulesets alone.

**Why.** The script leaves a repository ruleset in place, so both would have applied, with the same `pull_request` parameters and a duplicate `CI` context. One source for the rules means a change to the standard reaches this repository without a second edit here.

**Rejected.** Keeping the repository ruleset beside the organization ones, which duplicates every rule. Applying only the two properties, which the maintainer declined in favor of the script's full apply.

**Companion.** https://github.com/UAMS-Web/uamswp-bis-regenerate/issues/16

## 2026-12-02 The license moves to GPL-3.0-or-later (#46)

**Decision.** The plugin is licensed `GPL-3.0-or-later`: the header, `readme.txt` and `composer.json` declare it, `LICENSE` holds the GPL-3.0 text from the plugin template, and the header carries the template's license notice block. This supersedes the license half of the 2026-12-01 entry (#1); that entry's uninstall decision stands.

**Why.** The maintainer chose to match the plugin template, which declares `GPL-3.0-or-later`. WordPress.org accepts the license, and the existing "or later" wording already lets the code be used under version 3.

**Rejected.** Staying on `GPL-2.0-or-later`, which leaves this plugin the one that differs from the template.

**Companion.** https://github.com/UAMS-Web/uamswp-bis-regenerate/issues/46

## 2026-12-02 The lookup reference and the CI and packaging text live in the wiki (#52)

**Decision.** The README keeps the overview, how to use the plugin, development notes and credits. The `CI` and `Packaging` text, which the wiki already held, and the "How an image's entries are found" reference move to the wiki; the README links to each.

**Why.** The `github-wiki` skill puts long-form and reference content in the wiki and says two copies drift. The maintainer chose to move the lookup reference as well.

**Rejected.** Keeping the lookup section in the README, which is searchable by a web search while a wiki of this size is not indexed by search engines; the move accepts that cost. Also rejected: GitHub Pages, which would index the pages but adds a site for three short sections.

**Companion.** https://github.com/UAMS-Web/uamswp-bis-regenerate/issues/52

## 2026-12-03 The download carries `LICENSE` (#71)

**Decision.** The download keep-list holds `LICENSE` beside the runtime files.

**Why.** The GPL asks that recipients get a copy of the license, and the release ZIP is how a site that installs by hand receives the plugin.

**Rejected.** Also shipping `readme.txt` and the translation template, which the plugin does not run and the license does not ask for.

**Companion.** https://github.com/UAMS-Web/uamswp-bis-regenerate/issues/71

## 2026-12-26 The mutation run and its launch check name the Unit test files from one list (#118)

**Decision.** `scripts/mutation-test-files.php` finds every `*Test.php` under `tests/Unit` when a run starts and stops when there is none. `composer mutate` and the new `composer test:mutation-instrument` both name those files. The shared chain runs the second in place of its bare launch check.

**Why.** The bare check lets Pest scan `tests/`, which Patchwork cannot read under Pest's mutation wrapper, so the weekly run stopped before it tested a mutant. `composer mutate` names its files and does not scan, so the check was testing an invocation that is not used here. The list written into `composer.json` had also lost `BannedFunctionsTest.php`.

**Rejected.** Keeping the list in `composer.json`, which a new test file can be left out of. Moving `antecedent/patchwork` to 2.2.6 or later in this change: it changes a dependency, and the list would still need an edit for each new test file.

**Companion.** https://github.com/UAMS-Web/uamswp-bis-regenerate/issues/118

## 2026-12-27 The integration suite also runs at the floor, WordPress 6.8 on PHP 8.2 (#117)

**Decision.** `integration` gains a third leg, WordPress 6.8 on PHP 8.2, single site. `CI` needs it through the `integration` job. `tests/Integration/composer.json` resolves against PHP 8.2 (`config.platform.php` is `8.2.0`), and all three legs install that one lock file. The floor leg does not install the root Composer setup, whose tools need PHP 8.4. `wp-phpunit` stays at `~7.1.0` on every leg.

**Why.** Static analysis against 6.8 stubs and a PHP 8.2 syntax check run no code, so nothing showed that the plugin works on the versions its header declares. `UAMS-Web/wordpress-plugin-template#116` made the same choice for new plugins.

**Rejected.** The shared chain's `integration: true`, which has no multisite leg. Lowering the root setup to PHP 8.2, which would hold back the Unit suite's tools for a job that does not use them.

**Companion.** https://github.com/UAMS-Web/uamswp-bis-regenerate/issues/117
