<?php

/**
 * Hook registration, with array callables so remove_action() can find them.
 *
 * Brain Monkey keeps actions and filters apart (WordPress does not), so each hook is
 * checked with the function that matches how it was added. Brain Monkey also identifies
 * an object callback by class and method, not by instance, so which instance holds a
 * hook is tested in the Integration suite.
 */

declare(strict_types=1);

use function Brain\Monkey\Actions\expectAdded;

it('registers every action on its own instance', function (string $hook, string $method): void {
    $plugin = new UAMSWP_BIS_Regenerate;
    $plugin->register_hooks();

    expect(has_action($hook, [$plugin, $method]))->not->toBeFalse();
})->with([
    ['admin_menu', 'add_tools_page'],
    ['admin_post_uamswp_bis_regenerate', 'handle_request'],
    ['admin_notices', 'render_notice'],
    ['admin_init', 'handle_bis_link'],
    ['delete_attachment', 'on_delete_attachment'],
    ['enable-media-replace-upload-done', 'on_replace'],
]);

it('takes all three arguments Enable Media Replace passes after a replace', function (): void {
    expectAdded('enable-media-replace-upload-done')->once()->with(Mockery::type('array'), 10, 3);

    (new UAMSWP_BIS_Regenerate)->register_hooks();
});

it('adds the Tools page late, after Better Image Sizes adds its entry', function (): void {
    $plugin = new UAMSWP_BIS_Regenerate;
    $plugin->register_hooks();

    expect(has_action('admin_menu', [$plugin, 'add_tools_page']))->toBe(99);
});

it('registers every filter on its own instance', function (string $hook, string $method): void {
    $plugin = new UAMSWP_BIS_Regenerate;
    $plugin->register_hooks();

    expect(has_filter($hook, [$plugin, $method]))->not->toBeFalse();
})->with([
    ['media_row_actions', 'add_row_action'],
    ['attachment_fields_to_edit', 'add_attachment_field'],
    ['media_row_actions', 'remove_bis_row_action'],
    ['attachment_fields_to_edit', 'remove_bis_field'],
    ['bulk_actions-upload', 'add_bulk_action'],
    ['handle_bulk_actions-upload', 'handle_bulk_action'],
]);
