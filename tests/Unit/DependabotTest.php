<?php

/**
 * `.github/dependabot.yml` held against the manifests the repository really has: an entry
 * for a directory with no manifest, or a manifest with no entry, fails here. The YAML is
 * read line by line (the Unit suite carries no YAML parser), which is enough for the flat
 * shape the file uses: `package-ecosystem`, then `directory` or a `directories` list.
 */

declare(strict_types=1);

/**
 * The (ecosystem, directory) pairs the file lists, as "ecosystem /dir" strings, sorted.
 *
 * @return list<string>
 */
function dependabot_test_listed(string $yaml): array
{
    $pairs = [];
    $ecosystem = null;
    $in_directories = false;

    foreach (preg_split('/\R/', $yaml) ?: [] as $line) {
        if (preg_match('/^\s*#/', $line) === 1) {
            continue;
        }

        if (preg_match('/^\s*-\s*package-ecosystem:\s*(\S+)/', $line, $m) === 1) {
            $ecosystem = $m[1];
            $in_directories = false;
        } elseif ($ecosystem !== null && preg_match('/^\s+directory:\s*(\S+)/', $line, $m) === 1) {
            $pairs[] = $ecosystem.' '.trim($m[1], '\'"');
            $in_directories = false;
        } elseif ($ecosystem !== null && preg_match('/^\s+directories:\s*$/', $line) === 1) {
            $in_directories = true;
        } elseif ($in_directories && preg_match('/^\s+-\s*(\S+)\s*$/', $line, $m) === 1) {
            $pairs[] = $ecosystem.' '.trim($m[1], '\'"');
        } elseif ($in_directories && preg_match('/^\s*\S/', $line) === 1) {
            $in_directories = false;
        }
    }

    sort($pairs);

    return $pairs;
}

/**
 * The (ecosystem, directory) pairs the tracked files call for, sorted.
 *
 * @return list<string>
 */
function dependabot_test_expected(): array
{
    $root = dirname(__DIR__, 2);
    $output = [];
    exec('git -C '.escapeshellarg($root).' ls-files', $output, $status);
    expect($status)->toBe(0);

    $pairs = [];
    foreach ($output as $path) {
        // The synced agent trees carry manifests of their own; none is this repository's.
        if (preg_match('#^\.(claude|agents|cursor)/#', $path) === 1) {
            continue;
        }

        $directory = '/'.ltrim(dirname($path) === '.' ? '' : dirname($path), '/');
        $name = basename($path);

        if ($name === 'composer.json') {
            $pairs[] = 'composer '.$directory;
        } elseif ($name === 'package.json') {
            $pairs[] = 'npm '.$directory;
        } elseif (preg_match('#^\.github/workflows/[^/]+\.ya?ml$#', $path) === 1) {
            $pairs[] = 'github-actions /';
        } elseif ($name === 'action.yml' && str_starts_with($path, '.github/actions/')) {
            $pairs[] = 'github-actions '.$directory;
        }
    }

    $pairs = array_values(array_unique($pairs));
    sort($pairs);

    return $pairs;
}

it('lists an entry for every manifest the repository has, and none without one', function (): void {
    $yaml = (string) file_get_contents(dirname(__DIR__, 2).'/.github/dependabot.yml');

    expect(dependabot_test_listed($yaml))->toBe(dependabot_test_expected());
});

it('reads the entries it should from a sample file', function (): void {
    $sample = "version: 2\nupdates:\n  - package-ecosystem: npm\n    directory: /\n"
        ."  - package-ecosystem: github-actions\n    directories:\n      - /\n      - /.github/actions/setup\n    schedule:\n      interval: weekly\n";

    expect(dependabot_test_listed($sample))->toBe(['github-actions /', 'github-actions /.github/actions/setup', 'npm /']);
});

it('runs every entry weekly', function (): void {
    $yaml = (string) file_get_contents(dirname(__DIR__, 2).'/.github/dependabot.yml');

    expect(substr_count($yaml, 'package-ecosystem:'))->toBe(substr_count($yaml, 'interval: weekly'));
    expect(substr_count($yaml, 'package-ecosystem:'))->toBe(substr_count($yaml, 'day: monday'));
});

it('keeps the WordPress stubs on 6.x by ignoring their major updates', function (): void {
    $yaml = (string) file_get_contents(dirname(__DIR__, 2).'/.github/dependabot.yml');
    $composer = (string) file_get_contents(dirname(__DIR__, 2).'/composer.json');

    expect($yaml)->toContain("- dependency-name: php-stubs/wordpress-stubs\n        update-types: ['version-update:semver-major']")
        ->and($composer)->toContain('"php-stubs/wordpress-stubs": "^6.8"');
});
