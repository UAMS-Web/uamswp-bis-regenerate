<?php

/**
 * Boundary values and exact arguments the other Unit files leave open: hook priorities,
 * the missing $wpdb, ID 1, the notice's escaping and the bulk action's ID filter.
 */

declare(strict_types=1);

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;

use function Brain\Monkey\Actions\expectAdded;
use function Brain\Monkey\Functions\stubEscapeFunctions;
use function Brain\Monkey\Functions\stubTranslationFunctions;
use function Brain\Monkey\Functions\when;

beforeEach(function (): void {
    stubTranslationFunctions();
    stubEscapeFunctions();
    $_GET = [];
});

afterEach(function (): void {
    $_GET = [];
    unset($GLOBALS['wpdb']);
});

it('init() registers the hooks', function (): void {
    expectAdded('admin_menu')->once();

    UAMSWP_BIS_Regenerate::init();
});

it('registers the bulk action handler with its priority and argument count', function (): void {
    Filters\expectAdded('handle_bulk_actions-upload')->once()->with(Mockery::type('array'), 10, 3);

    (new UAMSWP_BIS_Regenerate)->register_hooks();
});

it('registers our media filter with two arguments and the removal of theirs with one', function (string $hook, int $priority): void {
    Filters\expectAdded($hook)->once()->with(Mockery::type('array'), $priority, 2);
    Filters\expectAdded($hook)->once()->with(Mockery::type('array'), 11, 1);

    (new UAMSWP_BIS_Regenerate)->register_hooks();
})->with([['media_row_actions', 10], ['attachment_fields_to_edit', 100]]);

it('registers our button after the removal of theirs and after Regenerate Thumbnails', function (string $hook, string $ours, int $oursPriority, string $removal): void {
    $plugin = new UAMSWP_BIS_Regenerate;
    $plugin->register_hooks();

    expect(has_filter($hook, [$plugin, $ours]))->toBe($oursPriority)
        ->and(has_filter($hook, [$plugin, $removal]))->toBe(11);
})->with([
    ['media_row_actions', 'add_row_action', 10, 'remove_bis_row_action'],
    ['attachment_fields_to_edit', 'add_attachment_field', 100, 'remove_bis_field'],
]);

it('registers the Publish box button after Regenerate Thumbnails, which uses priority 99', function (): void {
    $plugin = new UAMSWP_BIS_Regenerate;
    $plugin->register_hooks();

    expect(has_action('attachment_submitbox_misc_actions', [$plugin, 'add_submit_box_button']))->toBe(100);
});

it('refuses to run without a $wpdb, or with something else in its place', function (mixed $value): void {
    if ($value === null) {
        unset($GLOBALS['wpdb']);
    } else {
        $GLOBALS['wpdb'] = $value;
    }

    expect(fn (): int => (new UAMSWP_BIS_Regenerate)->delete_empty_transients())
        ->toThrow(LogicException::class, 'needs $wpdb');
})->with([
    'unset' => [null],
    'not a wpdb' => [new stdClass],
]);

it('keeps an ID of 1', function (): void {
    expect(UAMSWP_BIS_Regenerate::parse_ids('1'))->toBe([1])
        ->and(UAMSWP_BIS_Regenerate::parse_ids('2 1'))->toBe([2, 1]);
});

it('looks up the transients of attachment 1 and none for 0', function (int $id, int $queries): void {
    when('wp_upload_dir')->justReturn(['basedir' => '/srv/uploads']);
    when('untrailingslashit')->returnArg();

    $wpdb = bis_mock_wpdb();
    $wpdb->shouldReceive('esc_like')->andReturnUsing(fn (string $text): string => $text);
    $wpdb->shouldReceive('prepare')->times($queries)->with(Mockery::any(), Mockery::any(), Mockery::any(), '%/bis-images/'.$id.'/%')->andReturn('PREPARED');
    $wpdb->shouldReceive('get_col')->times($queries)->andReturn([]);

    expect((new UAMSWP_BIS_Regenerate)->delete_transients_for($id))->toBe(0);
})->with([
    'one' => [1, 1],
    'zero' => [0, 0],
]);

it('passes the page callback as an object and a method', function (): void {
    when('current_user_can')->justReturn(true);
    when('add_management_page')->alias(function (string $title, string $menu, string $cap, string $slug, mixed $callback): void {
        assert(is_array($callback));
        expect($callback)->toHaveCount(2)
            ->and($callback[0] ?? null)->toBeInstanceOf(UAMSWP_BIS_Regenerate::class)
            ->and($callback[1] ?? null)->toBe('render_tools_page');
    });

    (new UAMSWP_BIS_Regenerate)->add_tools_page();
});

it('puts every field in the attachment button', function (): void {
    when('current_user_can')->justReturn(true);
    when('wp_attachment_is_image')->justReturn(true);
    when('admin_url')->alias(fn (string $path): string => 'https://example.org/wp-admin/'.$path);
    when('wp_nonce_url')->alias(fn (string $url, string $action): string => $url.'&n='.$action);

    $fields = (new UAMSWP_BIS_Regenerate)->add_attachment_field([], new WP_Post((object) ['ID' => 7]));

    expect($fields)->toBe(['uamswp_bis_regenerate' => [
        'label' => '',
        'input' => 'html',
        'html' => '<a href="https://example.org/wp-admin/admin-post.php?action=uamswp_bis_regenerate&ids=7&n=uamswp_bis_regenerate" class="button-secondary button-large" title="Clears the generated sizes and cached entries for this image, so it is resized on the next page view">Regenerate BIS Images</a>',
        'show_in_modal' => true,
        'show_in_edit' => false,
    ]]);
});

it('keeps only the IDs that are whole and positive in a bulk action', function (): void {
    when('current_user_can')->justReturn(true);
    when('get_post_type')->justReturn(false);
    when('wp_json_encode')->alias(fn (mixed $value): string|false => json_encode($value));
    when('add_query_arg')->alias(fn (string $key, string $value, string $url): string => rawurldecode($value));

    $json = (new UAMSWP_BIS_Regenerate)->handle_bulk_action('https://example.org/back', 'uamswp_bis_regenerate', ['1', '0.5', '0', 0, 'abc', 3]);

    expect(json_decode($json, true))->toBe(['done' => [], 'skipped' => [1, 3], 'folders' => 0, 'transients' => 0]);
});

it('encodes a summary WordPress cannot encode as an empty value', function (): void {
    when('wp_json_encode')->justReturn(false);
    when('add_query_arg')->alias(fn (string $key, string $value, string $url): string => $url.'|'.$value);

    expect(UAMSWP_BIS_Regenerate::with_notice('https://example.org/back', []))->toBe('https://example.org/back|');
});

it('keeps one-digit IDs and ignores a list that is not an array', function (): void {
    when('get_attached_file')->justReturn(false);
    $notice = UAMSWP_BIS_Regenerate::notice_for(['done' => [1], 'skipped' => 'x', 'folders' => 1, 'transients' => 1]);

    expect($notice['messages'])->toBe([
        'Regenerated ID 1: removed 1 folder(s) and 1 cached entries. They will be queued again on the next page view.',
    ]);
});

it('escapes the translated notice lines and joins them with a line break', function (): void {
    when('current_user_can')->justReturn(true);
    when('sanitize_text_field')->returnArg();
    when('wp_unslash')->returnArg();
    when('get_attached_file')->justReturn(false);
    when('__')->alias(fn (string $text): string => '<'.$text);
    when('esc_html')->alias(fn (string $text): string => htmlspecialchars($text, ENT_QUOTES));
    Functions\expect('wp_kses')
        ->once()
        ->with('&lt;Regenerated &lt;ID 12: removed 0 folder(s) and 0 cached entries. They will be queued again on the next page view.<br>&lt;Skipped 99: not an image attachment on this site.', ['br' => []])
        ->andReturn('KSES');
    $_GET[UAMSWP_BIS_Regenerate::NOTICE_ARG] = (string) json_encode(['done' => [12], 'skipped' => [99]]);

    ob_start();
    (new UAMSWP_BIS_Regenerate)->render_notice();

    expect((string) ob_get_clean())->toBe('<div class="notice notice-success is-dismissible"><p>KSES</p></div>');
});

it('clears the transients of an attachment as WordPress deletes it', function (): void {
    when('wp_upload_dir')->justReturn(['basedir' => '/srv/uploads']);
    when('untrailingslashit')->returnArg();

    $wpdb = bis_mock_wpdb();
    $wpdb->shouldReceive('esc_like')->andReturnUsing(fn (string $text): string => $text);
    $wpdb->shouldReceive('prepare')->once()->with(Mockery::any(), Mockery::any(), Mockery::any(), '%/bis-images/12/%')->andReturn('PREPARED');
    $wpdb->shouldReceive('get_col')->once()->andReturn(['_transient_image_sizer_a']);
    Functions\expect('delete_transient')->once()->with('image_sizer_a')->andReturn(true);

    (new UAMSWP_BIS_Regenerate)->on_delete_attachment(12);
});
