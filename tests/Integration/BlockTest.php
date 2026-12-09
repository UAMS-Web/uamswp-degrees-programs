<?php

/**
 * The block inside a real WordPress, without TablePress loaded.
 *
 * Rendering from a real TablePress table is checked end to end against a site
 * with TablePress active (see the Accessibility wiki page).
 */

declare(strict_types=1);

namespace UAMSWeb\DegreesPrograms\Tests\Integration;

use UAMSWeb\DegreesPrograms\Block;
use UAMSWeb\DegreesPrograms\Tests\Support\IntegrationTestCase;
use WP_Block_Type_Registry;

final class BlockTest extends IntegrationTestCase
{
    public function test_the_block_is_registered_from_block_json(): void
    {
        $block = WP_Block_Type_Registry::get_instance()->get_registered(Block::NAME);

        $this->assertNotNull($block);
        $this->assertIsArray($block->attributes);
        $this->assertSame('cards', $block->attributes['displayStyle']['default']);
        $this->assertContains(Block::EDITOR_HANDLE, $block->editor_script_handles);
        $this->assertTrue(wp_script_is(Block::EDITOR_HANDLE, 'registered'));
    }

    public function test_the_main_file_registers_the_plugin_autoloader(): void
    {
        $main = dirname(__DIR__, 2).'/uamswp-degrees-programs.php';
        $registered = array_filter(
            spl_autoload_functions(),
            static fn (mixed $loader): bool => $loader instanceof \Closure
                && (new \ReflectionFunction($loader))->getFileName() === $main
        );

        $this->assertCount(1, $registered);
        $this->assertTrue(function_exists('uamswp_degrees_programs_load_class'));
    }

    public function test_an_editor_sees_why_the_block_is_empty_when_tablepress_is_missing(): void
    {
        $editor = self::factory()->user->create(['role' => 'editor']);
        $this->assertIsInt($editor);
        wp_set_current_user($editor);

        $this->assertStringContainsString('needs the TablePress plugin', render_block(['blockName' => Block::NAME, 'attrs' => ['tableId' => '1'], 'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => []]));
    }

    public function test_a_visitor_sees_nothing_when_tablepress_is_missing(): void
    {
        wp_set_current_user(0);

        $this->assertSame('', render_block(['blockName' => Block::NAME, 'attrs' => ['tableId' => '1'], 'innerBlocks' => [], 'innerHTML' => '', 'innerContent' => []]));
    }
}
