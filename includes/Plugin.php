<?php

/**
 * Wires the plugin into WordPress.
 */

declare(strict_types=1);

namespace UAMSWeb\DegreesPrograms;

defined('ABSPATH') || exit;

final class Plugin
{
    /**
     * Register every hook the plugin uses.
     */
    public static function boot(): void
    {
        add_action('init', [self::class, 'load_textdomain']);
        add_action('init', [Block::class, 'register']);
        add_action('enqueue_block_editor_assets', [Block::class, 'editor_data']);
    }

    /**
     * Load the plugin's translations.
     *
     * WordPress loads them on demand for plugins on WordPress.org; a plugin
     * that is not hosted there loads them itself.
     */
    public static function load_textdomain(): void
    {
        load_plugin_textdomain(
            'uamswp-degrees-programs',
            false,
            dirname(plugin_basename(UAMSWP_DEGREES_PROGRAMS_FILE)).'/languages'
        );
    }

    /**
     * Run on activation. Never deletes data.
     *
     * The first activation records the version so a later release can tell
     * which migrations to run.
     */
    public static function activate(): void
    {
        add_option('uamswp_degrees_programs_version', UAMSWP_DEGREES_PROGRAMS_VERSION, '', false);
    }

    /**
     * Run on deactivation. The plugin schedules nothing and keeps its one option, so there is nothing to do.
     */
    public static function deactivate(): void {}
}
