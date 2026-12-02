<?php

/**
 * A request to Better Image Sizes' old regenerate link runs our regenerate and returns to where it came from.
 *
 * handle_bis_link() ends in exit, so each test lets wp_safe_redirect() throw and reads the URL off the exception.
 */

declare(strict_types=1);

use function Brain\Monkey\Functions\expect;
use function Brain\Monkey\Functions\when;

/**
 * Thrown by the stubbed wp_safe_redirect(), in place of the exit that follows it.
 */
final class BisLinkRedirected extends RuntimeException {}

beforeEach(function (): void {
    $_GET = [];
    when('sanitize_text_field')->returnArg();
    when('wp_unslash')->returnArg();
    when('current_user_can')->justReturn(true);
    when('admin_url')->alias(fn (string $path): string => 'https://example.org/wp-admin/'.$path);
    when('add_query_arg')->alias(fn (string $key, string $value, string $url): string => $url.'|'.$key.'='.rawurldecode($value));
    when('wp_json_encode')->alias(fn (mixed $value): string|false => json_encode($value));
    when('wp_safe_redirect')->alias(function (string $url): never {
        throw new BisLinkRedirected($url);
    });
});

afterEach(function (): void {
    $_GET = [];
    unset($GLOBALS['wpdb']);
});

/**
 * The query string of BIS's own regenerate link for IDs 12 and 34.
 *
 * @return array<string, string>
 */
function bis_link_request(): array
{
    return ['page' => 'better-image-sizes/better-image-sizes.php', 'delete-bis-image' => '', 'ids' => '12,34', 'bis_nonce' => 'abc'];
}

it('does nothing on a request that is not the BIS regenerate link', /** @param array<string, mixed> $get */ function (array $get): void {
    $_GET = $get;
    expect('wp_verify_nonce')->never();
    expect('wp_safe_redirect')->never();

    (new UAMSWP_BIS_Regenerate)->handle_bis_link();
})->with([
    'no query' => [[]],
    'no nonce' => [['delete-bis-image' => '', 'ids' => '12']],
    'no ids' => [['delete-bis-image' => '', 'bis_nonce' => 'abc']],
    'ids is an array' => [['delete-bis-image' => '', 'ids' => ['12'], 'bis_nonce' => 'abc']],
    'nonce is an array' => [['delete-bis-image' => '', 'ids' => '12', 'bis_nonce' => ['abc']]],
]);

it('does nothing for a user who cannot regenerate', function (): void {
    $_GET = bis_link_request();
    when('current_user_can')->justReturn(false);
    expect('wp_verify_nonce')->never();
    expect('wp_safe_redirect')->never();

    (new UAMSWP_BIS_Regenerate)->handle_bis_link();
});

it('does nothing when the BIS nonce is empty', function (): void {
    $_GET = ['delete-bis-image' => '', 'ids' => '12', 'bis_nonce' => ''];
    expect('wp_verify_nonce')->never();
    expect('wp_safe_redirect')->never();

    (new UAMSWP_BIS_Regenerate)->handle_bis_link();
});

it('does nothing when the BIS nonce does not verify', function (): void {
    $_GET = bis_link_request();
    expect('wp_verify_nonce')->once()->with('abc', 'delete_bis_image')->andReturn(false);
    expect('wp_upload_dir')->never();
    expect('wp_safe_redirect')->never();

    (new UAMSWP_BIS_Regenerate)->handle_bis_link();
});

it('regenerates each ID the link names and redirects back with the summary', function (): void {
    $_GET = bis_link_request();
    expect('wp_verify_nonce')->once()->with('abc', 'delete_bis_image')->andReturn(1);
    when('wp_get_referer')->justReturn('https://example.org/wp-admin/upload.php?mode=list');
    when('get_post_type')->alias(fn (int $id): string => $id === 34 ? 'page' : 'attachment');
    when('wp_attachment_is_image')->justReturn(true);
    when('wp_upload_dir')->justReturn(['basedir' => sys_get_temp_dir().'/uamswp-bis-link-'.getmypid()]);
    when('untrailingslashit')->returnArg();
    when('delete_transient')->justReturn(true);

    $wpdb = bis_mock_wpdb();
    $wpdb->shouldReceive('esc_like')->andReturnUsing(fn (string $text): string => $text);
    $wpdb->shouldReceive('prepare')->once()->with(Mockery::any(), Mockery::any(), Mockery::any(), '%/bis-images/12/%')->andReturn('Q12');
    $wpdb->shouldReceive('get_col')->once()->with('Q12')->andReturn(['_transient_image_sizer_a']);

    $url = '';
    try {
        (new UAMSWP_BIS_Regenerate)->handle_bis_link();
    } catch (BisLinkRedirected $bisLinkRedirected) {
        $url = $bisLinkRedirected->getMessage();
    }

    \expect($url)->toBe('https://example.org/wp-admin/upload.php?mode=list|bis_regenerated={"done":[12],"skipped":[34],"folders":0,"transients":1}');
});

it('falls back to the Media Library when there is no referer', function (): void {
    $_GET = bis_link_request();
    when('wp_verify_nonce')->justReturn(1);
    when('wp_get_referer')->justReturn(false);
    when('get_post_type')->justReturn(false);

    $url = '';
    try {
        (new UAMSWP_BIS_Regenerate)->handle_bis_link();
    } catch (BisLinkRedirected $bisLinkRedirected) {
        $url = $bisLinkRedirected->getMessage();
    }

    \expect($url)->toStartWith('https://example.org/wp-admin/upload.php|bis_regenerated=');
});
