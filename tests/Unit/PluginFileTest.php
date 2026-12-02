<?php

/**
 * The main plugin file: the PHP floor guard and the header-derived version constant.
 *
 * The file runs top to bottom when it is included, and PHP_VERSION cannot be changed, so each
 * test includes a copy of it with the floor raised (or left alone), the constant renamed and
 * the class require replaced by a flag. That keeps the branch under test the file's own code
 * and lets one process run both branches.
 *
 * @see uamswp-bis-regenerate.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;

use function Brain\Monkey\Functions\stubEscapeFunctions;
use function Brain\Monkey\Functions\stubTranslationFunctions;

/**
 * The main plugin file's source, with the three hooks into it this test file needs checked present.
 */
function bis_plugin_file_source(): string
{
    $source = (string) file_get_contents(dirname(__DIR__, 2).'/uamswp-bis-regenerate.php');

    foreach (["version_compare(PHP_VERSION, '8.2', '<')", 'UAMSWP_BIS_REGENERATE_VERSION', "require_once __DIR__.'/includes/class-uamswp-bis-regenerate.php';"] as $needle) {
        expect($source)->toContain($needle);
    }

    return $source;
}

/**
 * Stands in for add_action() in the included copy: Brain Monkey cannot name a static closure,
 * so the hooks the file adds are recorded here instead.
 */
function bis_capture_action(string $hook, callable $callback): void
{
    bis_plugin_file_actions($hook, $callback);
}

/**
 * The hooks recorded by bis_capture_action(), as [hook, callback] pairs. Called with a hook it
 * records one; called with no arguments it returns them; with `$reset` it clears them first.
 *
 * @return list<array{0: string, 1: callable}>
 */
function bis_plugin_file_actions(?string $hook = null, ?callable $callback = null, bool $reset = false): array
{
    static $actions = [];

    if ($reset) {
        $actions = [];
    }

    if ($hook !== null && $callback !== null) {
        $actions[] = [$hook, $callback];
    }

    return $actions;
}

/**
 * Includes a copy of the plugin file and returns the name of the constant it defines.
 *
 * `$floor` replaces the 8.2 the guard compares against, so a floor above the running PHP
 * takes the below-the-floor branch. The class require becomes a flag, `$GLOBALS['bis_plugin_file_loaded']`,
 * and add_action() becomes bis_capture_action(), which fills bis_plugin_file_actions().
 */
function bis_include_plugin_file(string $floor): string
{
    $constant = 'BIS_TEST_VERSION_'.bin2hex(random_bytes(4));
    $copy = strtr(bis_plugin_file_source(), [
        "version_compare(PHP_VERSION, '8.2', '<')" => "version_compare(PHP_VERSION, '".$floor."', '<')",
        'UAMSWP_BIS_REGENERATE_VERSION' => $constant,
        "require_once __DIR__.'/includes/class-uamswp-bis-regenerate.php';" => "\$GLOBALS['bis_plugin_file_loaded'] = true;",
        'add_action(' => 'bis_capture_action(',
    ]);

    expect($copy)->toContain("'".$floor."', '<'")->and($copy)->toContain($constant)->and($copy)->toContain('bis_capture_action(');

    $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'uamswp-bis-plugin-'.bin2hex(random_bytes(4)).'.php';
    file_put_contents($path, $copy);

    try {
        include $path;
    } finally {
        unlink($path);
    }

    return $constant;
}

beforeEach(function (): void {
    stubTranslationFunctions();
    stubEscapeFunctions();
    unset($GLOBALS['bis_plugin_file_loaded']);
    bis_plugin_file_actions(reset: true);
});

afterEach(function (): void {
    unset($GLOBALS['bis_plugin_file_loaded']);
    bis_plugin_file_actions(reset: true);
});

it('registers an error notice and loads nothing else on a PHP below the floor', function (): void {
    Functions\expect('get_file_data')->never();

    $constant = bis_include_plugin_file('999.0');

    $actions = bis_plugin_file_actions();
    expect($actions)->toHaveCount(1)
        ->and($actions[0][0])->toBe('admin_notices')
        ->and(isset($GLOBALS['bis_plugin_file_loaded']))->toBeFalse()
        ->and(defined($constant))->toBeFalse();

    $callback = $actions[0][1];
    ob_start();
    $callback();

    expect(ob_get_clean())->toBe('<div class="notice notice-error"><p>UAMSWP BIS Regenerate requires PHP 8.2 or newer and has not loaded.</p></div>');
});

it('loads the plugin and defines the version from the header on a PHP at or above the floor', function (): void {
    Functions\expect('get_file_data')
        ->once()
        ->with(Mockery::type('string'), ['Version' => 'Version'])
        ->andReturn(['Version' => '9.8.7']);

    $constant = bis_include_plugin_file('8.2');

    $hooks = array_column(bis_plugin_file_actions(), 0);
    expect($hooks)->toBe(['plugins_loaded'])
        ->and($GLOBALS['bis_plugin_file_loaded'] ?? false)->toBeTrue()
        ->and(constant($constant))->toBe('9.8.7');
});

/**
 * The first capture group of a pattern run over a string, or an empty string when it does not match.
 */
function bis_first_match(string $pattern, string $subject): string
{
    preg_match($pattern, $subject, $matches);

    return $matches[1] ?? '';
}

it('guards on the same PHP floor the header declares', function (): void {
    $source = bis_plugin_file_source();
    $composer = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/composer.json'), true);
    $require = is_array($composer) && is_array($composer['require'] ?? null) ? $composer['require'] : [];
    $guard = bis_first_match("/version_compare\(PHP_VERSION, '([\d.]+)', '<'\)/", $source);

    expect($guard)->toMatch('/^\d+\.\d+$/')
        ->and(bis_first_match('/^ \* Requires PHP:\s+(\S+)\s*$/m', $source))->toBe($guard)
        ->and(ltrim(is_string($require['php'] ?? null) ? $require['php'] : '', '>=^~ '))->toBe($guard);
});
