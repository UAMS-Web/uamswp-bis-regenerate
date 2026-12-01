<?php

/**
 * Deleting the bis-images/{ID} folder, with a real temporary folder and a mocked WP_Filesystem.
 */

declare(strict_types=1);

use Brain\Monkey\Functions;

use function Brain\Monkey\Functions\when;

/**
 * The plugin's private folder delete, called directly.
 */
function bis_delete_folder(int $id): bool
{
    $result = (new ReflectionMethod(UAMSWP_BIS_Regenerate::class, 'delete_folder'))->invoke(new UAMSWP_BIS_Regenerate, $id);
    assert(is_bool($result));

    return $result;
}

/**
 * The directory the plugin's WordPress include path points at, with the core file it requires.
 */
function bis_fake_core_file(): string
{
    $file = ABSPATH.'wp-admin/includes/file.php';
    if (! is_dir(dirname($file))) {
        mkdir(dirname($file), 0777, true);
    }

    if (! is_file($file)) {
        file_put_contents($file, "<?php\n");
    }

    return $file;
}

/**
 * The uploads folder this file's tests build their bis-images folders in.
 */
function bis_folder_base(): string
{
    return sys_get_temp_dir().DIRECTORY_SEPARATOR.'uamswp-bis-folder-'.getmypid();
}

/**
 * The bis-images folder, as the plugin derives it from that uploads folder.
 */
function bis_folder_root(): string
{
    return bis_folder_base().DIRECTORY_SEPARATOR.'bis-images';
}

beforeEach(function (): void {
    mkdir(bis_folder_root().DIRECTORY_SEPARATOR.'12', 0777, true);

    when('wp_upload_dir')->justReturn(['basedir' => bis_folder_base()]);
    when('untrailingslashit')->alias(fn (string $path): string => rtrim($path, '/\\'));
    bis_fake_core_file();
});

afterEach(function (): void {
    unset($GLOBALS['wp_filesystem']);

    foreach ([bis_folder_root().DIRECTORY_SEPARATOR.'12', bis_folder_root().DIRECTORY_SEPARATOR.'34', bis_folder_root(), bis_folder_base()] as $dir) {
        if (is_dir($dir)) {
            rmdir($dir);
        }
    }
});

it('removes the folder through WP_Filesystem, recursively', function (): void {
    Functions\expect('WP_Filesystem')->once();
    $filesystem = Mockery::mock(WP_Filesystem_Base::class);
    $filesystem->shouldReceive('rmdir')->once()->with(bis_folder_root().DIRECTORY_SEPARATOR.'12', true)->andReturn(true);
    $GLOBALS['wp_filesystem'] = $filesystem;

    expect(bis_delete_folder(12))->toBeTrue();
});

it('reports false when the filesystem could not remove the folder', function (): void {
    Functions\expect('WP_Filesystem')->once();
    $filesystem = Mockery::mock(WP_Filesystem_Base::class);
    $filesystem->shouldReceive('rmdir')->once()->andReturn(false);
    $GLOBALS['wp_filesystem'] = $filesystem;

    expect(bis_delete_folder(12))->toBeFalse();
});

it('reports false when WordPress sets up no filesystem', function (): void {
    Functions\expect('WP_Filesystem')->once();
    $GLOBALS['wp_filesystem'] = null;

    expect(bis_delete_folder(12))->toBeFalse();
});

it('reports false, and touches no filesystem, when the image has no folder', function (): void {
    Functions\expect('WP_Filesystem')->never();

    expect(bis_delete_folder(99))->toBeFalse();
});

it('reports false, and touches no filesystem, when the root is empty', function (): void {
    when('apply_filters')->justReturn('');
    Functions\expect('WP_Filesystem')->never();

    expect(bis_delete_folder(12))->toBeFalse();
});

it('counts each folder removed when several images are regenerated', function (): void {
    mkdir(bis_folder_root().DIRECTORY_SEPARATOR.'34', 0777, true);
    when('get_post_type')->justReturn('attachment');
    when('wp_attachment_is_image')->justReturn(true);
    when('WP_Filesystem')->justReturn(true);

    $filesystem = Mockery::mock(WP_Filesystem_Base::class);
    $filesystem->shouldReceive('rmdir')->twice()->andReturn(true);
    $GLOBALS['wp_filesystem'] = $filesystem;

    $wpdb = bis_mock_wpdb();
    $wpdb->shouldReceive('esc_like')->andReturnUsing(fn (string $text): string => $text);
    $wpdb->shouldReceive('prepare')->andReturn('PREPARED');
    $wpdb->shouldReceive('get_col')->andReturn(['_transient_image_sizer_a']);
    when('delete_transient')->justReturn(true);

    try {
        $summary = (new UAMSWP_BIS_Regenerate)->regenerate_many([12, 34]);
    } finally {
        unset($GLOBALS['wpdb']);
    }

    expect($summary)->toBe(['done' => [12, 34], 'skipped' => [], 'folders' => 2, 'transients' => 2]);
});

it('regenerates an attachment whose ID is 1', function (): void {
    when('get_post_type')->justReturn('attachment');
    when('wp_attachment_is_image')->justReturn(true);

    $wpdb = bis_mock_wpdb();
    $wpdb->shouldReceive('esc_like')->andReturnUsing(fn (string $text): string => $text);
    $wpdb->shouldReceive('prepare')->andReturn('PREPARED');
    $wpdb->shouldReceive('get_col')->andReturn([]);

    try {
        $result = (new UAMSWP_BIS_Regenerate)->regenerate(1);
    } finally {
        unset($GLOBALS['wpdb']);
    }

    expect($result)->toBe(['folder' => false, 'transients' => 0]);
});
