<?php

declare(strict_types=1);

/**
 * Runs the shared mutation instrument check with the test files `composer mutate` names.
 *
 * The check's default probe lets Pest scan `tests/`, which Patchwork cannot read under the mutation
 * stream wrapper. The mutation run names its test files, so the probe names the same ones.
 *
 * Usage: composer test:mutation-instrument
 */

chdir(dirname(__DIR__));

$command = [PHP_BINARY, '.claude/skills/pcov-setup/scripts/check-mutation-instrument.php'];

foreach (require __DIR__.'/mutation-test-files.php' as $test) {
    $command[] = '--arg='.$test;
}

$process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes);

exit($process === false ? 2 : proc_close($process));
