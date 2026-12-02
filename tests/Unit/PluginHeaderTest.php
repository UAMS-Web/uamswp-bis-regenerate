<?php

/**
 * The plugin header, composer.json and readme.txt, read as text so no WordPress is needed,
 * held in agreement: a Version, Requires at least or Requires PHP that drifts between them
 * fails here instead of reaching a release.
 *
 * Written after the template's tests/Unit/PluginHeaderTest.php, trimmed to the fields this
 * plugin declares and extended to compare the
 * header with composer.json and readme.txt.
 *
 * @see uamswp-bis-regenerate.php
 */

declare(strict_types=1);

/**
 * The main plugin file: the one root `*.php` file whose header carries a `Plugin Name:` line.
 */
function plugin_header_test_main_source(): string
{
    $root = dirname(__DIR__, 2);
    $found = [];

    foreach (glob($root.'/*.php') ?: [] as $path) {
        $source = (string) file_get_contents($path);

        if (preg_match('/^[ \t\/*#@]*Plugin Name:\s+\S/mi', substr($source, 0, 8192)) === 1) {
            $found[] = $source;
        }
    }

    expect($found)->toHaveCount(1, 'Exactly one root PHP file carries a Plugin Name header.');

    return $found[0];
}

/**
 * A header field as get_file_data() reads it: the pattern WordPress runs over the first 8 KB.
 */
function plugin_header_test_field(string $source, string $field): ?string
{
    $pattern = '/^(?:[ \t]*<\?php)?[ \t\/*#@]*'.preg_quote($field, '/').':\s+(.*)$/mi';

    if (preg_match($pattern, substr($source, 0, 8192), $matches) !== 1) {
        return null;
    }

    return trim((string) preg_replace('/\s*(?:\*\/|\?>).*/', '', $matches[1]));
}

/**
 * A readme.txt header field (`Stable tag: 1.0.0`), read from the lines above the first section.
 */
function plugin_header_test_readme_field(string $field): ?string
{
    $readme = (string) file_get_contents(dirname(__DIR__, 2).'/readme.txt');
    $head = explode('== Description ==', $readme, 2)[0];

    if (preg_match('/^'.preg_quote($field, '/').':\s*(.+)$/mi', $head, $matches) !== 1) {
        return null;
    }

    return trim($matches[1]);
}

/**
 * composer.json's `require.php` constraint with its operator removed (">=8.2" becomes "8.2").
 */
function plugin_header_test_composer_php(): string
{
    $composer = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/composer.json'), true);
    $constraint = is_array($composer) && is_array($composer['require'] ?? null) ? ($composer['require']['php'] ?? '') : '';

    return ltrim(is_string($constraint) ? $constraint : '', '>=^~ ');
}

it('names the repository in the Plugin URI header', function (): void {
    $uri = plugin_header_test_field(plugin_header_test_main_source(), 'Plugin URI');

    expect($uri)->toBe('https://github.com/UAMS-Web/uamswp-bis-regenerate');
});

it('declares the author, license, update URI and text domain', function (): void {
    $source = plugin_header_test_main_source();

    expect(plugin_header_test_field($source, 'Author'))->toBe('UAMS Web Services')
        ->and(plugin_header_test_field($source, 'Author URI'))->toBe('https://communications.uams.edu/web/')
        ->and(plugin_header_test_field($source, 'License'))->toBe('GPL-3.0-or-later')
        ->and(plugin_header_test_field($source, 'License URI'))->toBe('https://www.gnu.org/licenses/gpl-3.0.html')
        ->and(plugin_header_test_field($source, 'Update URI'))->toBe('false')
        ->and(plugin_header_test_field($source, 'Text Domain'))->toBe('uamswp-bis-regenerate');
});

it('writes the Version header as a three-segment release number', function (): void {
    $version = plugin_header_test_field(plugin_header_test_main_source(), 'Version');

    expect($version)->toMatch('/^\d+\.\d+\.\d+$/');
});

it('finds the header version within the first 8 KB, as core reads it', function (): void {
    $source = plugin_header_test_main_source();

    expect(strpos($source, 'Version:'))->toBeLessThan(8192)
        ->and(plugin_header_test_field($source, 'Version'))->not->toBeNull();
});

it('matches the readme Stable tag to the header Version', function (): void {
    expect(plugin_header_test_readme_field('Stable tag'))
        ->toBe(plugin_header_test_field(plugin_header_test_main_source(), 'Version'));
});

it('matches the readme Requires at least to the header', function (): void {
    expect(plugin_header_test_readme_field('Requires at least'))
        ->toBe(plugin_header_test_field(plugin_header_test_main_source(), 'Requires at least'));
});

it('matches the readme Requires PHP to the header', function (): void {
    expect(plugin_header_test_readme_field('Requires PHP'))
        ->toBe(plugin_header_test_field(plugin_header_test_main_source(), 'Requires PHP'));
});

it('matches composer.json require.php to the header Requires PHP', function (): void {
    expect(plugin_header_test_composer_php())
        ->toBe(plugin_header_test_field(plugin_header_test_main_source(), 'Requires PHP'));
});

it('matches the readme License to the header License', function (): void {
    expect(plugin_header_test_readme_field('License'))
        ->toBe(plugin_header_test_field(plugin_header_test_main_source(), 'License'));
});

it('matches the readme License URI to the header License URI', function (): void {
    expect(plugin_header_test_readme_field('License URI'))
        ->toBe(plugin_header_test_field(plugin_header_test_main_source(), 'License URI'));
});

it('declares the same license in composer.json as in the header', function (): void {
    $composer = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/composer.json'), true);

    expect(is_array($composer) ? ($composer['license'] ?? null) : null)
        ->toBe(plugin_header_test_field(plugin_header_test_main_source(), 'License'));
});

it('ships the GPL-3.0 text and carries the license notice under the header', function (): void {
    $license = (string) file_get_contents(dirname(__DIR__, 2).'/LICENSE');
    $source = plugin_header_test_main_source();

    expect($license)->toContain('GNU GENERAL PUBLIC LICENSE')
        ->and($license)->toContain('Version 3, 29 June 2007')
        ->and($source)->toContain('Copyright (C) 2026 University of Arkansas for Medical Sciences')
        ->and($source)->toContain('the terms of the GNU General Public License as published by the Free Software')
        ->and($source)->toContain('Foundation, either version 3 of the License, or (at your option) any later');
});
