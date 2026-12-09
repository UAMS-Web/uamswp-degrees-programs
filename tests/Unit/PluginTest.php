<?php

/**
 * UAMSWeb\DegreesPrograms\Plugin, with WordPress mocked.
 *
 * @see includes/Plugin.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use UAMSWeb\DegreesPrograms\Block;
use UAMSWeb\DegreesPrograms\Plugin;

use function Brain\Monkey\Actions\expectAdded;

beforeEach(function (): void {
    if (! defined('UAMSWP_DEGREES_PROGRAMS_FILE')) {
        define('UAMSWP_DEGREES_PROGRAMS_FILE', '/plugins/uamswp-degrees-programs/uamswp-degrees-programs.php');
        define('UAMSWP_DEGREES_PROGRAMS_VERSION', '0.1.0');
    }
});

it('registers its hooks on boot', function (): void {
    expectAdded('init')->once()->with([Plugin::class, 'load_textdomain']);
    expectAdded('init')->once()->with([Block::class, 'register']);
    expectAdded('enqueue_block_editor_assets')->once()->with([Block::class, 'editor_data']);

    Plugin::boot();
});

it('loads the translations from the languages folder', function (): void {
    Functions\when('plugin_basename')->justReturn('uamswp-degrees-programs/uamswp-degrees-programs.php');
    Functions\expect('load_plugin_textdomain')
        ->once()
        ->with('uamswp-degrees-programs', false, 'uamswp-degrees-programs/languages');

    Plugin::load_textdomain();
});

it('records the version on activation and deletes nothing', function (): void {
    Functions\expect('add_option')->once()->with('uamswp_degrees_programs_version', '0.1.0', '', false);
    Functions\expect('delete_option')->never();

    Plugin::activate();
});

it('deletes nothing on deactivation', function (): void {
    Functions\expect('delete_option')->never();

    Plugin::deactivate();
});
