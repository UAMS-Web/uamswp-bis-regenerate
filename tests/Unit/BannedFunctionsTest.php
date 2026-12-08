<?php

/**
 * Shipped PHP calls no debugging or evaluation function.
 *
 * Pest's `arch()` cannot enforce this: it resolves targets through Composer's PSR-4 prefixes,
 * and the plugin's class is global-namespace and loaded by `require_once`, so a rule on it
 * passes whatever the class calls. This test reads the shipped files with `token_get_all()`
 * instead, which sees code and skips comments and string literals.
 *
 * `exit` stays allowed: the `defined('ABSPATH') || exit;` guards, the `WP_UNINSTALL_PLUGIN`
 * guard in `uninstall.php` and the stop after `wp_safe_redirect()`. `die` is banned.
 */

declare(strict_types=1);

/**
 * Function names a shipped file must not call.
 *
 * @return list<string>
 */
function banned_functions_test_names(): array
{
    return ['var_dump', 'print_r', 'var_export', 'dd', 'dump'];
}

/**
 * Each banned call or construct in a PHP source, as "line: name".
 *
 * `eval` and `die` are language constructs with their own tokens. The others are calls: a name
 * followed by `(` that is not a method, a static call, a declaration or an instantiation.
 *
 * @return list<string>
 */
function banned_functions_test_scan(string $source): array
{
    $tokens = array_values(array_filter(
        token_get_all($source),
        static fn (mixed $token): bool => ! is_array($token) || ! in_array($token[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true),
    ));
    // cspell:ignore NULLSAFE (the PHP token constant).
    $not_a_call = [T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_DOUBLE_COLON, T_FUNCTION, T_NEW, T_CONST];
    $violations = [];

    foreach ($tokens as $index => $token) {
        if (! is_array($token)) {
            continue;
        }

        [$id, $text, $line] = $token;

        if ($id === T_EVAL) {
            $violations[] = "{$line}: eval";

            continue;
        }

        if ($id === T_EXIT && strtolower($text) === 'die') {
            $violations[] = "{$line}: die";

            continue;
        }

        if (! in_array($id, [T_STRING, T_NAME_FULLY_QUALIFIED], true)) {
            continue;
        }

        $previous = $tokens[$index - 1] ?? null;
        $next = $tokens[$index + 1] ?? null;
        $name = strtolower(ltrim($text, '\\'));

        if ($next === '(' && in_array($name, banned_functions_test_names(), true)
            && (! is_array($previous) || ! in_array($previous[0], $not_a_call, true))) {
            $violations[] = "{$line}: {$name}";
        }
    }

    return $violations;
}

/**
 * The PHP files the plugin ships: everything under `includes/`, the main file, `uninstall.php`.
 *
 * @return list<string>
 */
function banned_functions_test_shipped_files(): array
{
    $root = dirname(__DIR__, 2);
    $files = array_merge(
        glob($root.'/includes/*.php') ?: [],
        [$root.'/uamswp-bis-regenerate.php', $root.'/uninstall.php'],
    );

    return array_values(array_filter($files, is_file(...)));
}

/**
 * The violations a fixture under tests/Support/banned-functions holds, scanned as PHP.
 *
 * @return list<string>
 */
function banned_functions_test_fixture(string $name): array
{
    return banned_functions_test_scan((string) file_get_contents(dirname(__DIR__)."/Support/banned-functions/{$name}.php.txt"));
}

it('finds each banned name in a fixture, with its line', function (): void {
    expect(banned_functions_test_fixture('violations'))->toBe([
        '2: eval',
        '3: var_dump',
        '4: print_r',
        '5: var_export',
        '6: dd',
        '7: dump',
        '8: die',
        '9: var_dump',
        '10: die',
    ]);
});

it('does not count a banned name in a comment, a string, a method or a declaration', function (): void {
    expect(banned_functions_test_fixture('clean'))->toBe([]);
});

it('calls no banned function in the files the plugin ships', function (): void {
    $files = banned_functions_test_shipped_files();

    expect($files)->toHaveCount(3);

    $violations = [];

    foreach ($files as $file) {
        foreach (banned_functions_test_scan((string) file_get_contents($file)) as $violation) {
            [$line, $name] = explode(': ', $violation, 2);
            $violations[] = basename($file).':'.$line.' calls '.$name;
        }
    }

    expect($violations)->toBe([], implode("\n", $violations));
});
