The plugin is public and runs its checks in GitHub Actions, from `.github/workflows/ci.yml`. It runs on every pull request, on every push to `main`, weekly, and by hand.

## The jobs

| Job | What it runs | Notes |
| --- | --- | --- |
| `checks` | The shared chain in `UAMS-Web/uams-ci-workflows`, pinned to a release tag in `.github/workflows/ci.yml` | Linux only (the chain's default), mutation testing on over `includes/`, plus the plugin jobs: floor lint on PHP 8.2, the download-archive check and phpcs. The unit suite runs as `composer test:unit`. Its checks report as `checks / <job name> (<operating system>)`. |
| `integration` | `composer test:integration` in three legs: single site, multisite, and the floor | A plain job beside the call, because its MySQL service and WordPress download are not in the chain. The first two legs run WordPress 7.1, the version `tests/Integration/composer.json` pins `wp-phpunit` to, on PHP 8.4. The floor leg runs WordPress 6.8 on PHP 8.2, the oldest versions the plugin's header declares, and installs only the Integration setup. |
| `spell` | `npm ci`, then `npm run spell` | cspell over the repository with `cspell.json` and `project-words.txt`. It refuses a run that checked fewer than 20 files. A flagged word is reworded first; a dictionary entry needs a stated reason. |
| `CI` | Reads the results of `checks`, `integration` and `spell` | The one check a ruleset requires from this workflow. It runs `if: always()` and fails unless every needed job reports `success`; a `skipped` or `cancelled` job fails it. |

Four more workflows run on pull requests: `pr-body-checks.yml` reports the `Attribution footer` and `Closing keywords` checks, `check-commit-session-links.yml` reads the commit messages for a link to a tool session, `check-pr-em-dashes.yml` reads the title, body and commit messages for an em dash, and `assign-author.yml` assigns the pull request, and the issues it closes, to its author.

The setup action (`.github/actions/setup/action.yml`) installs PHP 8.4 and the locked Composer dependencies. PHPStan scans `wp-phpunit`'s classes from the Integration setup, so `composer stan` installs that setup first.

## Adding a job, or moving the pin

- **A job added beside the call goes in the `needs:` list of `CI`.** The chain's `aggregate-needs` job fails the pull request when one is missing. Do not rename `CI`, and do not rename `checks` without changing that list.
- **To take a newer chain, move the tag** in the `checks` call to the next release of `UAMS-Web/uams-ci-workflows`. Dependabot does not move it.
- **Mutation testing runs on Linux.** A pull request or a push mutates the changed files under `includes/` and fails on any survivor (`--min=100`); a manual run mutates everything `composer mutate` covers. A survivor that cannot be killed carries a `@pest-mutate-ignore` annotation with its reason. A weekly `schedule:` run (Mondays, 07:17 UTC) mutates everything on `main`, under the chain's default full-run timeout of 180 minutes; a pull request keeps the 45-minute default.

## Required checks

A ruleset on `main` requires three contexts: `CI`, and the two pull-request body checks, `Attribution footer` and `Closing keywords`. Because only `CI` names this workflow, adding or renaming a job needs no ruleset edit.

## Background

The [decision log](https://github.com/UAMS-Web/uamswp-bis-regenerate/blob/main/docs/DECISIONS.md) records why the chain is shared and why `integration` stays beside it.
