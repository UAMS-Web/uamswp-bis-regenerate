<?php

/**
 * The repository files the plugin template carries, held in place: the sync delivers most of
 * them, `pr-body-checks.yml` is copied here, and a missing one fails this test instead of
 * going unnoticed. The template's `bug.md` and `change.md` issue templates are the sync's
 * numbered `1-bug.md` to `4-follow-up-cleanup.md` here.
 */

declare(strict_types=1);

/**
 * A repository file's contents, or null when it does not exist.
 */
function repository_files_test_read(string $path): ?string
{
    $full = dirname(__DIR__, 2).'/'.$path;

    return is_file($full) ? (string) file_get_contents($full) : null;
}

it('has each repository file the template carries', function (string $path): void {
    expect(repository_files_test_read($path))->not->toBeNull("{$path} is missing.");
})->with([
    'AGENTS.md',
    'CONTRIBUTING.md',
    '.github/pull_request_template.md',
    '.github/ISSUE_TEMPLATE/config.yml',
    '.github/ISSUE_TEMPLATE/1-bug.md',
    '.github/ISSUE_TEMPLATE/2-feature.md',
    '.github/workflows/pr-body-checks.yml',
]);

it('reports the two pull-request body checks a ruleset requires', function (): void {
    $workflow = repository_files_test_read('.github/workflows/pr-body-checks.yml');

    expect($workflow)->toContain('name: Attribution footer')
        ->and($workflow)->toContain('name: Closing keywords');
});

it("links the issue chooser to this repository's security advisory page", function (): void {
    $config = repository_files_test_read('.github/ISSUE_TEMPLATE/config.yml');

    expect($config)->toContain('https://github.com/UAMS-Web/uamswp-bis-regenerate/security/advisories/new')
        ->and($config)->not->toContain('wordpress-plugin-template');
});
