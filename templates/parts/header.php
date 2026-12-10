<?php

/**
 * Shared opening for every style: the UAMS module wrapper, the heading and description, the filter form and the result count.
 *
 * Included by a style template inside Block::render_template()'s closure, so
 * it reads the template's variables and sets more of its own.
 *
 * @var array{id: string, programs: list<Program>, columns: list<Column>, groups: list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>, options_label: string, accents: array<string, int>, heading: string, heading_level: int, hide_heading: bool, description: string, background: string, more: array{intro: string, text: string, url: string, description: string}|null, theme_buttons: bool, show_filters: bool, wrapper_attributes: string} $view
 */

declare(strict_types=1);
use UAMSWeb\DegreesPrograms\Column;
use UAMSWeb\DegreesPrograms\Program;

defined('ABSPATH') || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

/**
 * @var string $uamswp_dp_id
 * @var int $uamswp_dp_total
 * @var string $uamswp_dp_heading_tag
 * @var string $uamswp_dp_count
 * @var array<string, string> $uamswp_dp_strings
 * @var Closure(string): string $uamswp_dp_icon
 * @var string $uamswp_dp_button
 */
?>
<section <?php echo $view['wrapper_attributes']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() escapes its output.?> data-uamswp-dp data-strings="<?php echo esc_attr((string) wp_json_encode($uamswp_dp_strings)); ?>">
<div class="container-fluid">
<div class="row">
    <div class="col-12<?php echo $view['hide_heading'] && $view['description'] === '' ? ' uamswp-dp__visually-hidden' : ''; ?>">
        <<?php echo esc_html($uamswp_dp_heading_tag); ?> class="module-title uamswp-dp__heading<?php echo $view['hide_heading'] ? ' uamswp-dp__visually-hidden' : ''; ?>" id="<?php echo esc_attr($uamswp_dp_id.'-heading'); ?>"><span class="title"><?php echo esc_html($view['heading']); ?></span></<?php echo esc_html($uamswp_dp_heading_tag); ?>>
        <?php if ($view['description'] !== '') { ?>
            <div class="module-description uamswp-dp__lead"><p><?php echo esc_html($view['description']); ?></p></div>
        <?php } ?>
    </div>

    <div class="col-12">
    <div class="uamswp-dp__panel uamswp-dp__surface">
    <?php if ($view['show_filters'] && $uamswp_dp_total > 1) { ?>
        <form class="uamswp-dp__filters" role="search" aria-label="<?php esc_attr_e('Filter programs', 'uamswp-degrees-programs'); ?>" data-dp-filters hidden>
            <div class="uamswp-dp__field uamswp-dp__field--search">
                <label for="<?php echo esc_attr($uamswp_dp_id.'-search'); ?>"><?php esc_html_e('Search programs', 'uamswp-degrees-programs'); ?></label>
                <input type="search" id="<?php echo esc_attr($uamswp_dp_id.'-search'); ?>" name="search" autocomplete="off" spellcheck="false" data-dp-search>
            </div>

            <?php foreach ($view['groups'] as $uamswp_dp_g => $uamswp_dp_group) { ?>
                <?php $uamswp_dp_gid = $uamswp_dp_id.'-'.$uamswp_dp_group['id']; ?>
                <?php if ($uamswp_dp_group['control'] === 'select') { ?>
                    <div class="uamswp-dp__field" data-dp-group="<?php echo esc_attr((string) $uamswp_dp_g); ?>">
                        <label for="<?php echo esc_attr($uamswp_dp_gid); ?>"><?php echo esc_html($uamswp_dp_group['label']); ?></label>
                        <select id="<?php echo esc_attr($uamswp_dp_gid); ?>" name="<?php echo esc_attr($uamswp_dp_group['id']); ?>">
                            <option value=""><?php esc_html_e('All', 'uamswp-degrees-programs'); ?></option>
                            <?php foreach ($uamswp_dp_group['choices'] as $uamswp_dp_choice) { ?>
                                <option value="<?php echo esc_attr(sanitize_title($uamswp_dp_choice)); ?>"><?php echo esc_html($uamswp_dp_choice); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                <?php } else { ?>
                    <fieldset class="uamswp-dp__group" data-dp-group="<?php echo esc_attr((string) $uamswp_dp_g); ?>">
                        <legend><?php echo esc_html($uamswp_dp_group['label']); ?></legend>
                        <?php foreach ($uamswp_dp_group['choices'] as $uamswp_dp_index => $uamswp_dp_choice) { ?>
                            <div class="uamswp-dp__check">
                                <input type="checkbox" id="<?php echo esc_attr($uamswp_dp_gid.'-'.$uamswp_dp_index); ?>" name="<?php echo esc_attr($uamswp_dp_group['id']); ?>" value="<?php echo esc_attr(sanitize_title($uamswp_dp_choice)); ?>">
                                <label for="<?php echo esc_attr($uamswp_dp_gid.'-'.$uamswp_dp_index); ?>"><?php echo $uamswp_dp_icon($uamswp_dp_choice); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup from this file.?><?php echo esc_html($uamswp_dp_choice); ?></label>
                            </div>
                        <?php } ?>
                    </fieldset>
                <?php } ?>
            <?php } ?>

            <?php if ($view['groups'] !== []) { ?>
                <?php // With the search box alone there are no filters to reset; the empty state offers Clear search instead.?>
                <div class="uamswp-dp__actions">
                    <button type="reset" class="uamswp-dp__reset<?php echo esc_attr($uamswp_dp_button); ?>"><?php esc_html_e('Reset filters', 'uamswp-degrees-programs'); ?></button>
                </div>
            <?php } ?>
        </form>
    <?php } ?>

    <p class="uamswp-dp__status" role="status" data-dp-status><?php echo esc_html($uamswp_dp_count); ?></p>
