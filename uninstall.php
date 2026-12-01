<?php

/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Nothing to remove: the plugin registers no options, creates no post meta, schedules no
 * events and writes no transients. The `image_sizer_*` transients and the `bis-images`
 * folders it clears belong to the uams-2020 theme and Better Image Sizes, which keep
 * managing them after this plugin is gone.
 */

declare(strict_types=1);

if (! defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}
