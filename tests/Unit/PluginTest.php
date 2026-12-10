<?php

/**
 * UAMSWeb\DegreesPrograms\Plugin, with WordPress mocked.
 *
 * @see includes/Plugin.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use UAMSWeb\DegreesPrograms\Block;
use UAMSWeb\DegreesPrograms\Module;
use UAMSWeb\DegreesPrograms\Plugin;
use UAMSWeb\DegreesPrograms\Rest;

use function Brain\Monkey\Actions\expectAdded;
use function Brain\Monkey\Filters\expectAdded as expectFilterAdded;

it('registers its hooks on boot', function (): void {
    expectAdded('init')->once()->with([Plugin::class, 'load_textdomain']);
    expectAdded('init')->once()->with([Block::class, 'register']);
    expectAdded('enqueue_block_editor_assets')->once()->with([Block::class, 'editor_data']);
    expectAdded('rest_api_init')->once()->with([Rest::class, 'routes']);
    expectFilterAdded('allowed_block_types_all')->once()->with([Module::class, 'allow_on_templates'], 120, 2);
    expectAdded('after_setup_theme')->once()->with([Module::class, 'allow_on_legacy_templates']);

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
