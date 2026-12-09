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
        add_action('rest_api_init', [Rest::class, 'routes']);
        // After the UAMS 2020 theme's Marketing Landing Page allowlist, which runs at 110.
        add_filter('allowed_block_types_all', [Module::class, 'allow_on_templates'], 120, 2);
        // The theme's functions.php loads after plugins, so check for its deprecated hook once it has.
        add_action('after_setup_theme', [Module::class, 'allow_on_legacy_templates']);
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
}
