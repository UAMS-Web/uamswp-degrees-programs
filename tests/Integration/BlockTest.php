<?php

/**
 * The block inside a real WordPress, without TablePress loaded.
 *
 * Rendering from a real TablePress table is checked end to end against a site
 * with TablePress active (see the Accessibility wiki page).
 */

declare(strict_types=1);

namespace UAMSWeb\FilteredList\Tests\Integration;

use UAMSWeb\FilteredList\Block;
use UAMSWeb\FilteredList\Module;
use UAMSWeb\FilteredList\Tests\Support\IntegrationTestCase;
use WP_Block_Editor_Context;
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
        $main = dirname(__DIR__, 2).'/uamswp-filtered-list.php';
        $registered = array_filter(
            spl_autoload_functions(),
            static fn (mixed $loader): bool => $loader instanceof \Closure
                && (new \ReflectionFunction($loader))->getFileName() === $main
        );

        $this->assertCount(1, $registered);
        $this->assertTrue(function_exists('uamswp_filtered_list_load_class'));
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

    public function test_the_block_registers_the_module_settings_and_anchor_support(): void
    {
        $block = WP_Block_Type_Registry::get_instance()->get_registered(Block::NAME);

        $this->assertNotNull($block);
        $this->assertIsArray($block->attributes);
        $this->assertSame(Module::DEFAULT_BACKGROUND, $block->attributes['backgroundColor']['default']);
        $this->assertSame(Module::DEFAULT_WIDTH, $block->attributes['contentWidth']['default']);
        $this->assertSame(Module::DEFAULT_FILTERS_WIDTH, $block->attributes['filtersWidth']['default']);
        $this->assertArrayHasKey('anchor', $block->attributes);
        $this->assertFalse(block_has_support($block, 'align'));
    }

    /**
     * The UAMS 2020 theme replaces the Marketing Landing Page template's allowed blocks at priority 110.
     */
    public function test_the_block_joins_a_template_allowlist_set_after_the_default(): void
    {
        $theme_allowlist = static fn (mixed $allowed, WP_Block_Editor_Context $context): mixed => $context->post !== null
            && get_page_template_slug($context->post) === Module::MARKETING_TEMPLATE ? ['acf/cta', 'acf/link-list'] : $allowed;
        add_filter('allowed_block_types_all', $theme_allowlist, 110, 2);

        $marketing = self::factory()->post->create(['post_type' => 'page']);
        $this->assertIsInt($marketing);
        update_post_meta($marketing, '_wp_page_template', Module::MARKETING_TEMPLATE);
        $plain = self::factory()->post->create(['post_type' => 'page']);
        $this->assertIsInt($plain);

        $on_marketing = get_allowed_block_types(new WP_Block_Editor_Context(['post' => get_post($marketing)]));
        $on_plain = get_allowed_block_types(new WP_Block_Editor_Context(['post' => get_post($plain)]));

        remove_filter('allowed_block_types_all', $theme_allowlist, 110);

        $this->assertSame(['acf/cta', 'acf/link-list', Block::NAME], $on_marketing);
        $this->assertTrue($on_plain);
    }
}
