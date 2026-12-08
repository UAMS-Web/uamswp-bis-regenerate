<?php

/**
 * Plugin Name: UAMSWP BIS Regenerate
 * Plugin URI: https://github.com/UAMS-Web/uamswp-bis-regenerate
 * Description: Clears the Better Image Sizes files and the uams-2020 theme's cached image_sizer transients for an image, so the image goes back into the resize queue.
 * Version: 1.2.2
 * Requires at least: 6.8
 * Requires PHP: 8.2
 * Requires Plugins: better-image-sizes
 * Author: UAMS Web Services
 * Author URI: https://communications.uams.edu/web/
 * License: GPL-3.0-or-later
 * License URI: https://www.gnu.org/licenses/gpl-3.0.html
 * Update URI: false
 * Text Domain: uamswp-bis-regenerate
 *
 * UAMSWP BIS Regenerate
 * Copyright (C) 2026 University of Arkansas for Medical Sciences
 *
 * This program is free software: you can redistribute it and/or modify it under
 * the terms of the GNU General Public License as published by the Free Software
 * Foundation, either version 3 of the License, or (at your option) any later
 * version.
 *
 * This program is distributed in the hope that it will be useful, but WITHOUT
 * ANY WARRANTY; without even the implied warranty of MERCHANTABILITY or FITNESS
 * FOR A PARTICULAR PURPOSE. See the GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License along with
 * this program. If not, see <https://www.gnu.org/licenses/>.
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
