<?php

/**
 * The Media Library row link, the attachment-details button, the bulk action and the Tools page.
 */

declare(strict_types=1);

use Brain\Monkey\Functions;

use function Brain\Monkey\Functions\stubEscapeFunctions;
use function Brain\Monkey\Functions\stubTranslationFunctions;
use function Brain\Monkey\Functions\when;

beforeEach(function (): void {
    stubTranslationFunctions();
    stubEscapeFunctions();
    when('admin_url')->alias(fn (string $path): string => 'https://example.org/wp-admin/'.$path);
    when('wp_nonce_url')->alias(fn (string $url, string $action): string => $url.'&_wpnonce=nonce-for-'.$action);
});

function bis_attachment(int $id): WP_Post
{
    return new WP_Post((object) ['ID' => $id, 'post_mime_type' => 'image/jpeg']);
}

it('builds an admin-post URL with a nonce for one attachment', function (): void {
    expect((new UAMSWP_BIS_Regenerate)->action_url(42))
        ->toBe('https://example.org/wp-admin/admin-post.php?action=uamswp_bis_regenerate&ids=42&_wpnonce=nonce-for-uamswp_bis_regenerate');
});

it('adds the row link to an image for a user who can regenerate', function (): void {
    when('current_user_can')->justReturn(true);
    Functions\expect('wp_attachment_is_image')->once()->andReturn(true);

    $actions = (new UAMSWP_BIS_Regenerate)->add_row_action(['edit' => '<a>Edit</a>'], bis_attachment(42));

    expect($actions)->toHaveKeys(['edit', 'uamswp-bis-regenerate'])
        ->and($actions['uamswp-bis-regenerate'])->toContain('ids=42')
        ->and($actions['uamswp-bis-regenerate'])->toContain('_wpnonce=nonce-for-uamswp_bis_regenerate')
        ->and($actions['uamswp-bis-regenerate'])->toContain('Regenerate BIS Images');
});

it('accepts the regenerate_images capability as well as manage_options', function (): void {
    when('current_user_can')->alias(fn (string $cap): bool => $cap === 'regenerate_images');
    when('wp_attachment_is_image')->justReturn(true);

    expect((new UAMSWP_BIS_Regenerate)->add_row_action([], bis_attachment(42)))->toHaveKey('uamswp-bis-regenerate');
});

it('leaves the row actions alone for a non-image or a user who cannot regenerate', function (bool $can, bool $image): void {
    when('current_user_can')->justReturn($can);
    when('wp_attachment_is_image')->justReturn($image);

    expect((new UAMSWP_BIS_Regenerate)->add_row_action(['edit' => 'x'], bis_attachment(42)))->toBe(['edit' => 'x']);
})->with([
    'not allowed' => [false, true],
    'not an image' => [true, false],
]);

it('adds the button to the media modal only, without a label or the ID', function (): void {
    when('current_user_can')->justReturn(true);
    when('wp_attachment_is_image')->justReturn(true);

    $fields = (new UAMSWP_BIS_Regenerate)->add_attachment_field([], bis_attachment(42));
    expect($fields)->toHaveKey('uamswp_bis_regenerate');

    $field = $fields['uamswp_bis_regenerate'];
    assert(is_array($field));

    expect($field['input'])->toBe('html')
        ->and($field['label'])->toBe('')
        ->and($field['show_in_modal'])->toBeTrue()
        ->and($field['show_in_edit'])->toBeFalse()
        ->and($field['html'])->toContain('ids=42')
        ->and($field['html'])->toContain('class="button-secondary button-large"')
        ->and($field['html'])->toContain('title="')
        ->and($field['html'])->toContain('>Regenerate BIS Images</a>')
        ->and($field['html'])->not->toContain('ID 42');
});

it('adds the button to the Publish box in its own section', function (): void {
    when('current_user_can')->justReturn(true);
    when('wp_attachment_is_image')->justReturn(true);

    ob_start();
    (new UAMSWP_BIS_Regenerate)->add_submit_box_button(bis_attachment(42));
    $html = (string) ob_get_clean();

    expect($html)->toStartWith('<div class="misc-pub-section misc-pub-uamswp-bis-regenerate"><a href="')
        ->and($html)->toContain('ids=42')
        ->and($html)->toContain('class="button-secondary button-large"')
        ->and($html)->toEndWith('>Regenerate BIS Images</a></div>');
});

it('leaves the Publish box alone for a non-image or a user who cannot regenerate', function (bool $can, bool $image): void {
    when('current_user_can')->justReturn($can);
    when('wp_attachment_is_image')->justReturn($image);

    ob_start();
    (new UAMSWP_BIS_Regenerate)->add_submit_box_button(bis_attachment(42));

    expect((string) ob_get_clean())->toBe('');
})->with([
    'not allowed' => [false, true],
    'not an image' => [true, false],
]);

it('leaves the attachment fields alone for a user who cannot regenerate', function (): void {
    when('current_user_can')->justReturn(false);
    when('wp_attachment_is_image')->justReturn(true);

    expect((new UAMSWP_BIS_Regenerate)->add_attachment_field(['x' => 1], bis_attachment(42)))->toBe(['x' => 1]);
});

it('offers the bulk action only to a user who can regenerate', /** @param array<string, string> $expected */ function (bool $can, array $expected): void {
    when('current_user_can')->justReturn($can);

    expect((new UAMSWP_BIS_Regenerate)->add_bulk_action(['delete' => 'Delete']))->toBe($expected);
})->with([
    'allowed' => [true, ['delete' => 'Delete', 'uamswp_bis_regenerate' => 'Regenerate BIS Images']],
    'not allowed' => [false, ['delete' => 'Delete']],
]);

it('passes another bulk action, or a user who cannot regenerate, straight through', function (string $action, bool $can): void {
    when('current_user_can')->justReturn($can);
    Functions\expect('get_post_type')->never();

    expect((new UAMSWP_BIS_Regenerate)->handle_bulk_action('https://example.org/back', $action, [1, 2]))
        ->toBe('https://example.org/back');
})->with([
    'other action' => ['delete', true],
    'not allowed' => ['uamswp_bis_regenerate', false],
]);

it('adds the Tools page only for a user who can regenerate', function (bool $can, int $times): void {
    when('current_user_can')->justReturn($can);
    unset($GLOBALS['submenu']);
    Functions\expect('add_management_page')
        ->times($times)
        ->with('Better image sizes (Regenerate)', 'Better image sizes (Regenerate)', 'upload_files', 'uamswp-bis-regenerate', Mockery::type('array'), null);

    (new UAMSWP_BIS_Regenerate)->add_tools_page();
})->with([
    'allowed' => [true, 1],
    'not allowed' => [false, 0],
]);

/**
 * Sets the Tools submenu WordPress would hold, as $submenu['tools.php'].
 *
 * @param  array<mixed>  $submenu  The submenu items
 */
function bis_tools_submenu(array $submenu): void
{
    $GLOBALS['submenu'] = ['tools.php' => $submenu];
}

it('places the page directly after the Better Image Sizes entry in the Tools submenu', function (array $submenu, ?int $position): void {
    when('current_user_can')->justReturn(true);
    bis_tools_submenu($submenu);
    Functions\expect('add_management_page')->once()->with(Mockery::any(), Mockery::any(), Mockery::any(), Mockery::any(), Mockery::any(), $position);

    (new UAMSWP_BIS_Regenerate)->add_tools_page();
})->with([
    'in the middle' => [[['Available Tools', 'import', 'tools.php'], ['Better image sizes', 'read', 'better-image-sizes/better-image-sizes.php'], ['Export', 'export', 'export.php']], 2],
    'first' => [[['Better image sizes', 'read', 'better-image-sizes/better-image-sizes.php'], ['Export', 'export', 'export.php']], 1],
    'last' => [[['Export', 'export', 'export.php'], ['Import', 'import', 'import.php'], ['Better image sizes', 'read', 'better-image-sizes/better-image-sizes.php']], 3],
    'absent' => [[['Export', 'export', 'export.php'], ['Import', 'import', 'import.php']], null],
    'an empty submenu' => [[], null],
    'a title match is not the entry' => [[['Better image sizes', 'read', 'another/plugin.php']], null],
]);

it('leaves the page at the end when the Tools submenu is missing or not a list', function (mixed $submenu): void {
    when('current_user_can')->justReturn(true);
    $GLOBALS['submenu'] = $submenu;
    Functions\expect('add_management_page')->once()->with(Mockery::any(), Mockery::any(), Mockery::any(), Mockery::any(), Mockery::any(), null);

    (new UAMSWP_BIS_Regenerate)->add_tools_page();
})->with([
    'no submenu' => [null],
    'no Tools entry' => [['options-general.php' => []]],
    'a Tools entry that is not a list' => [['tools.php' => 'x']],
]);

it('skips a submenu item that is not a list', function (): void {
    when('current_user_can')->justReturn(true);
    bis_tools_submenu(['broken', ['Better image sizes', 'read', 'better-image-sizes/better-image-sizes.php']]);
    Functions\expect('add_management_page')->once()->with(Mockery::any(), Mockery::any(), Mockery::any(), Mockery::any(), Mockery::any(), 2);

    (new UAMSWP_BIS_Regenerate)->add_tools_page();
});

afterEach(function (): void {
    unset($GLOBALS['submenu']);
});

it('removes only the Better Image Sizes row link and keeps every other row action', function (): void {
    $actions = ['edit' => '<a>Edit</a>', 'bis-image-delete' => '<a>Regenerate BIS images</a>', 'uamswp-bis-regenerate' => '<a>Ours</a>'];

    expect((new UAMSWP_BIS_Regenerate)->remove_bis_row_action($actions))
        ->toBe(['edit' => '<a>Edit</a>', 'uamswp-bis-regenerate' => '<a>Ours</a>']);
});

it('removes only the Better Image Sizes attachment field and keeps every other field', function (): void {
    $fields = ['alt' => ['label' => 'Alt'], 'regenerate_bis_images' => ['label' => 'Better image sizes'], 'uamswp_bis_regenerate' => ['label' => 'Image sizer']];

    expect((new UAMSWP_BIS_Regenerate)->remove_bis_field($fields))
        ->toBe(['alt' => ['label' => 'Alt'], 'uamswp_bis_regenerate' => ['label' => 'Image sizer']]);
});

it('leaves the row actions and fields alone when Better Image Sizes added none', function (): void {
    $plugin = new UAMSWP_BIS_Regenerate;

    expect($plugin->remove_bis_row_action(['edit' => 'x']))->toBe(['edit' => 'x'])
        ->and($plugin->remove_bis_field(['alt' => 'x']))->toBe(['alt' => 'x']);
});
