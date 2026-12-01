<?php

/**
 * The Tools page markup and the request handler behind it.
 *
 * handle_request() ends in exit, so each test lets wp_safe_redirect() throw and reads the URL off the exception.
 */

declare(strict_types=1);

use Brain\Monkey\Functions;

use function Brain\Monkey\Functions\stubEscapeFunctions;
use function Brain\Monkey\Functions\stubTranslationFunctions;
use function Brain\Monkey\Functions\when;

/**
 * Thrown by the stubbed wp_safe_redirect(), in place of the exit that follows it.
 */
final class BisRedirected extends RuntimeException {}

beforeEach(function (): void {
    stubTranslationFunctions();
    stubEscapeFunctions();
    $_REQUEST = [];
    when('admin_url')->alias(fn (string $path): string => 'https://example.org/wp-admin/'.$path);
    when('wp_unslash')->returnArg();
    when('sanitize_text_field')->returnArg();
    when('wp_json_encode')->alias(fn (mixed $value): string|false => json_encode($value));
    when('add_query_arg')->alias(fn (string $key, string $value, string $url): string => $url.'|'.$key.'='.rawurldecode($value));
    when('wp_safe_redirect')->alias(function (string $url): never {
        throw new BisRedirected($url);
    });
    when('get_post_type')->justReturn(false);
});

afterEach(function (): void {
    $_REQUEST = [];
    unset($GLOBALS['wpdb']);
});

/**
 * Runs the handler and returns the URL it redirected to.
 */
function bis_handle(): string
{
    try {
        (new UAMSWP_BIS_Regenerate)->handle_request();
    } catch (BisRedirected $bisRedirected) {
        return $bisRedirected->getMessage();
    }

    throw new LogicException('handle_request() did not redirect.');
}

it('renders the form with its action, nonce, fields and button', function (): void {
    Functions\expect('wp_nonce_field')->once()->with('uamswp_bis_regenerate');
    Functions\expect('submit_button')->once()->with('Regenerate');

    ob_start();
    (new UAMSWP_BIS_Regenerate)->render_tools_page();
    $html = (string) ob_get_clean();

    expect($html)->toContain('<h1>Regenerate BIS image</h1>')
        ->and($html)->toContain('action="https://example.org/wp-admin/admin-post.php"')
        ->and($html)->toContain('<input type="hidden" name="action" value="uamswp_bis_regenerate">')
        ->and($html)->toContain('<input name="ids" id="bis-ids" type="text"')
        ->and($html)->toContain('<input name="clear_empty" type="checkbox" value="1">')
        ->and($html)->toContain('Attachment ID(s)')
        ->and($html)->toContain('Failed resizes')
        ->and($html)->toContain('Deletes the Better Image Sizes files and the cached image_sizer entries for an image.')
        ->and($html)->toContain('One ID, or several separated by commas or spaces.')
        ->and($html)->toContain('Also clear every cached empty result on this site');
});

it('refuses a user who cannot regenerate, before checking the nonce', function (): void {
    when('current_user_can')->justReturn(false);
    Functions\expect('wp_die')
        ->once()
        ->with('You are not allowed to regenerate images.', '', ['response' => 403])
        ->andThrow(new RuntimeException('died'));
    Functions\expect('check_admin_referer')->never();

    expect(fn () => (new UAMSWP_BIS_Regenerate)->handle_request())->toThrow(RuntimeException::class, 'died');
});

it('regenerates the IDs it was given and redirects back with the summary', function (): void {
    when('current_user_can')->justReturn(true);
    Functions\expect('check_admin_referer')->once()->with('uamswp_bis_regenerate');
    when('wp_get_referer')->justReturn('https://example.org/wp-admin/tools.php?page=x');
    $_REQUEST['ids'] = '12 99';

    expect(bis_handle())->toBe('https://example.org/wp-admin/tools.php?page=x|bis_regenerated={"done":[],"skipped":[12,99],"folders":0,"transients":0}');
});

it('falls back to the Tools page when there is no referer', function (): void {
    when('current_user_can')->justReturn(true);
    when('check_admin_referer')->justReturn(1);
    when('wp_get_referer')->justReturn(false);

    expect(bis_handle())->toStartWith('https://example.org/wp-admin/tools.php?page=uamswp-bis-regenerate|');
});

it('treats IDs that are not a string as none', function (): void {
    when('current_user_can')->justReturn(true);
    when('check_admin_referer')->justReturn(1);
    when('wp_get_referer')->justReturn('https://example.org/back');
    $_REQUEST['ids'] = ['12'];

    expect(bis_handle())->toBe('https://example.org/back|bis_regenerated={"done":[],"skipped":[],"folders":0,"transients":0}');
});

it('clears the empty results too when the box is ticked, and counts them', function (): void {
    when('current_user_can')->justReturn(true);
    when('check_admin_referer')->justReturn(1);
    when('wp_get_referer')->justReturn('https://example.org/back');
    when('delete_transient')->justReturn(true);
    $_REQUEST['clear_empty'] = '1';

    $wpdb = bis_mock_wpdb();
    $wpdb->shouldReceive('esc_like')->andReturnUsing(fn (string $text): string => $text);
    $wpdb->shouldReceive('prepare')->once()->andReturn('PREPARED');
    $wpdb->shouldReceive('get_col')->once()->andReturn(['_transient_image_sizer_a', '_transient_image_sizer_b']);

    expect(bis_handle())->toBe('https://example.org/back|bis_regenerated={"done":[],"skipped":[],"folders":0,"transients":0,"empty":2}');
});

it('leaves the empty results alone when the box is not ticked', function (string $value): void {
    when('current_user_can')->justReturn(true);
    when('check_admin_referer')->justReturn(1);
    when('wp_get_referer')->justReturn('https://example.org/back');
    $_REQUEST['clear_empty'] = $value;

    expect(bis_handle())->not->toContain('"empty"');
})->with(['0', '']);
