<?php

declare(strict_types=1);

/**
 * Runs `composer mutate`: Pest mutation testing over `includes/`, with the Unit test files named.
 *
 * Usage: composer mutate [-- <pest arguments>]
 */

chdir(dirname(__DIR__));

$tests = require __DIR__.'/mutation-test-files.php';

$process = proc_open(
    [PHP_BINARY, 'vendor/bin/pest', ...$tests, '--mutate', '--path=includes', ...array_slice($argv, 1)],
    [STDIN, STDOUT, STDERR],
    $pipes
);

exit($process === false ? 2 : proc_close($process));
