<?php

declare(strict_types=1);

/**
 * `composer mutate` and the instrument check name their test files from one list. A file missing
 * from that list leaves its mutants untested, so every
 * test file in the folder has to be in it. The list also holds files from nested folders.
 */
it('names every Unit test file for the mutation run', function (): void {
    $root = dirname(__DIR__, 2);
    $listed = require $root.'/scripts/mutation-test-files.php';
    $expected = array_map(
        static fn (string $path): string => 'tests/Unit/'.basename($path),
        glob($root.'/tests/Unit/*Test.php') ?: []
    );

    expect($expected)->toContain('tests/Unit/MutationScriptsTest.php', 'tests/Unit/BannedFunctionsTest.php')
        ->and($listed)->toContain(...$expected);
});

it('runs the mutation scripts from Composer', function (string $script): void {
    $composer = (string) file_get_contents(dirname(__DIR__, 2).'/composer.json');

    expect($composer)->toContain('@php scripts/'.$script);
})->with(['mutate.php', 'check-mutation-instrument.php']);
