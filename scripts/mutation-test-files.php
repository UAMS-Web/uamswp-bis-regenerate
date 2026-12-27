<?php

declare(strict_types=1);

/**
 * Lists the Unit test files that the mutation run and its instrument check name.
 *
 * The files are named, not scanned for, because Patchwork's stream wrapper cannot read a directory
 * under Pest's mutation wrapper. They are found here, every `*Test.php` under `tests/Unit`, so a new
 * test file is named without an edit, and an empty result stops the run instead of mutating with no
 * tests. The list is built in PHP because Windows does not expand a glob in a Composer script.
 *
 * @return list<string> Repository-relative test file paths, sorted.
 */
return (static function (): array {
    $root = dirname(__DIR__);
    $tests = [];

    $files = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root.'/tests/Unit', FilesystemIterator::SKIP_DOTS)
    );

    foreach ($files as $file) {
        if ($file->isFile() && str_ends_with($file->getFilename(), 'Test.php')) {
            $tests[] = str_replace('\\', '/', substr($file->getPathname(), strlen($root) + 1));
        }
    }

    sort($tests);

    if ($tests === []) {
        fwrite(STDERR, "mutation: no *Test.php file under tests/Unit\n");
        exit(2);
    }

    return $tests;
})();
