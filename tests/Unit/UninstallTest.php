<?php

declare(strict_types=1);

/**
 * Runs uninstall.php in its own PHP process, the way WordPress includes it, and returns
 * what it printed. A runner script follows the include with a marker `echo`, so the output
 * says whether execution got past the guard. (A script file, not `php -r`, because Windows
 * mangles the quotes in a `-r` argument.)
 */
function bis_run_uninstall(bool $define_constant): string
{
    $runner = tempnam(sys_get_temp_dir(), 'bis-uninstall-');
    if ($runner === false) {
        throw new RuntimeException('Could not create a temporary runner script.');
    }

    $lines = ['<?php'];
    if ($define_constant) {
        $lines[] = "define('WP_UNINSTALL_PLUGIN', 'uamswp-bis-regenerate/uamswp-bis-regenerate.php');";
    }

    $lines[] = 'require '.var_export(dirname(__DIR__, 2).'/uninstall.php', true).';';
    $lines[] = "echo 'PAST-GUARD';";
    file_put_contents($runner, implode("\n", $lines)."\n");

    $output = [];
    exec(escapeshellarg(PHP_BINARY).' '.escapeshellarg($runner).' 2>&1', $output, $status);
    unlink($runner);
    expect($status)->toBe(0);

    return implode("\n", $output);
}

it('exits at the guard when WP_UNINSTALL_PLUGIN is not defined', function (): void {
    expect(bis_run_uninstall(false))->toBe('');
});

it('runs through when WordPress defines WP_UNINSTALL_PLUGIN', function (): void {
    expect(bis_run_uninstall(true))->toBe('PAST-GUARD');
});
