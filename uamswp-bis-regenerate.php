<?php

/**
 * Plugin Name: UAMSWP BIS Regenerate
 * Plugin URI: https://github.com/UAMS-Web/uamswp-bis-regenerate
 * Description: Clears the Better Image Sizes files and the uams-2020 theme's cached image_sizer transients for an image, so the image goes back into the resize queue.
 * Version: 1.0.0
 * Requires at least: 6.8
 * Requires PHP: 8.2
 * Requires Plugins: better-image-sizes
 * Author: UAMS Web Services
 * Author URI: https://communications.uams.edu/web/
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * Update URI: false
 * Text Domain: uamswp-bis-regenerate
 */

declare(strict_types=1);

defined('ABSPATH') || exit;

/*
 * The floor guard. `Requires PHP` in the header stops an install on an older
 * PHP, but not a site that is downgraded underneath an active plugin, where the
 * alternative to this notice is a fatal error.
 */
if (version_compare(PHP_VERSION, '8.2', '<')) {
    add_action('admin_notices', static function (): void {
        echo '<div class="notice notice-error"><p>'
            .esc_html__('UAMSWP BIS Regenerate requires PHP 8.2 or newer and has not loaded.', 'uamswp-bis-regenerate')
            .'</p></div>';
    });

    return;
}

// The header's Version is the only place the release number is written.
define('UAMSWP_BIS_REGENERATE_VERSION', get_file_data(__FILE__, ['Version' => 'Version'])['Version']);

require_once __DIR__.'/includes/class-uamswp-bis-regenerate.php';

add_action('plugins_loaded', [UAMSWP_BIS_Regenerate::class, 'init']);
