<?php

/**
 * Display style: cards with filters.
 *
 * Works without JavaScript: every card shows its description and program page
 * link, and the filter form stays hidden. view.js removes the form's `hidden`
 * attribute, turns each card's name into a button that opens the details
 * window, and filters the list.
 *
 * Variables: $view, from Block::render().
 *
 * @var array{id: string, programs: list<Program>, facets: array{levels: list<string>, colleges: list<string>, formats: list<string>}, accents: array<string, int>, heading: string, heading_level: int, show_filters: bool, wrapper_attributes: string} $view
 */

declare(strict_types=1);

use UAMSWeb\DegreesPrograms\Program;

defined('ABSPATH') || exit;

// Block::render_template() includes this file inside a closure, so these variables are local, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$uamswp_dp_id = $view['id'];
$uamswp_dp_total = count($view['programs']);
$uamswp_dp_heading_tag = 'h'.$view['heading_level'];
$uamswp_dp_card_tag = 'h'.min(6, $view['heading_level'] + 1);

/*
 * Delivery format icons. Decorative: each one sits beside its visible text
 * label, so every SVG is aria-hidden and the text carries the meaning.
 */
$uamswp_dp_icons = [
    'on-campus' => '<path d="M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6"/>',
    'online' => '<rect x="4" y="5" width="16" height="11" rx="1"/><path d="M2 19h20"/>',
    'hybrid' => '<path d="M4 7h11l-3-3M20 17H9l3 3"/>',
];
$uamswp_dp_icon = static function (string $format) use ($uamswp_dp_icons): string {
    return '<svg class="uamswp-dp__icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.($uamswp_dp_icons[$format] ?? '').'</svg>';
};

/* translators: %d: number of programs. */
$uamswp_dp_count = sprintf(_n('%d program', '%d programs', $uamswp_dp_total, 'uamswp-degrees-programs'), $uamswp_dp_total);

$uamswp_dp_strings = [
    /* translators: 1: number of programs shown, 2: total number of programs. */
    'showing' => __('Showing %1$d of %2$d programs', 'uamswp-degrees-programs'),
    /* translators: %d: total number of programs. */
    'all' => __('Showing all %d programs', 'uamswp-degrees-programs'),
    'details' => __('details', 'uamswp-degrees-programs'),
];
?>
<div <?php echo $view['wrapper_attributes']; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- get_block_wrapper_attributes() escapes its output.?> data-uamswp-dp data-strings="<?php echo esc_attr((string) wp_json_encode($uamswp_dp_strings)); ?>">
    <?php if ($view['heading'] !== '') { ?>
        <<?php echo esc_html($uamswp_dp_heading_tag); ?> class="uamswp-dp__heading" id="<?php echo esc_attr($uamswp_dp_id.'-heading'); ?>"><?php echo esc_html($view['heading']); ?></<?php echo esc_html($uamswp_dp_heading_tag); ?>>
    <?php } ?>

    <?php if ($view['show_filters'] && $uamswp_dp_total > 1) { ?>
        <form class="uamswp-dp__filters" role="search" aria-label="<?php esc_attr_e('Filter programs', 'uamswp-degrees-programs'); ?>" data-dp-filters hidden>
            <div class="uamswp-dp__field uamswp-dp__field--search">
                <label for="<?php echo esc_attr($uamswp_dp_id.'-search'); ?>"><?php esc_html_e('Search programs', 'uamswp-degrees-programs'); ?></label>
                <input type="search" id="<?php echo esc_attr($uamswp_dp_id.'-search'); ?>" name="search" autocomplete="off" spellcheck="false" data-dp-search>
            </div>

            <?php if (count($view['facets']['colleges']) > 1) { ?>
                <div class="uamswp-dp__field">
                    <label for="<?php echo esc_attr($uamswp_dp_id.'-college'); ?>"><?php esc_html_e('College', 'uamswp-degrees-programs'); ?></label>
                    <select id="<?php echo esc_attr($uamswp_dp_id.'-college'); ?>" name="college" data-dp-college>
                        <option value=""><?php esc_html_e('All colleges', 'uamswp-degrees-programs'); ?></option>
                        <?php foreach ($view['facets']['colleges'] as $uamswp_dp_college) { ?>
                            <option value="<?php echo esc_attr(sanitize_title($uamswp_dp_college)); ?>"><?php echo esc_html($uamswp_dp_college); ?></option>
                        <?php } ?>
                    </select>
                </div>
            <?php } ?>

            <?php if (count($view['facets']['levels']) > 1) { ?>
                <fieldset class="uamswp-dp__group">
                    <legend><?php esc_html_e('Program level', 'uamswp-degrees-programs'); ?></legend>
                    <?php foreach ($view['facets']['levels'] as $uamswp_dp_index => $uamswp_dp_level) { ?>
                        <div class="uamswp-dp__check">
                            <input type="checkbox" id="<?php echo esc_attr($uamswp_dp_id.'-level-'.$uamswp_dp_index); ?>" name="level" value="<?php echo esc_attr(sanitize_title($uamswp_dp_level)); ?>" data-dp-level>
                            <label for="<?php echo esc_attr($uamswp_dp_id.'-level-'.$uamswp_dp_index); ?>"><?php echo esc_html($uamswp_dp_level); ?></label>
                        </div>
                    <?php } ?>
                </fieldset>
            <?php } ?>

            <?php if (count($view['facets']['formats']) > 1) { ?>
                <fieldset class="uamswp-dp__group">
                    <legend><?php esc_html_e('Format', 'uamswp-degrees-programs'); ?></legend>
                    <?php foreach ($view['facets']['formats'] as $uamswp_dp_format) { ?>
                        <div class="uamswp-dp__check">
                            <input type="checkbox" id="<?php echo esc_attr($uamswp_dp_id.'-format-'.$uamswp_dp_format); ?>" name="format" value="<?php echo esc_attr($uamswp_dp_format); ?>" data-dp-format>
                            <label for="<?php echo esc_attr($uamswp_dp_id.'-format-'.$uamswp_dp_format); ?>"><?php echo $uamswp_dp_icon($uamswp_dp_format); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup from this file.?><?php echo esc_html(Program::FORMATS[$uamswp_dp_format]); ?></label>
                        </div>
                    <?php } ?>
                </fieldset>
            <?php } ?>

            <div class="uamswp-dp__actions">
                <button type="reset" class="uamswp-dp__reset has-background has-text-color"><?php esc_html_e('Reset filters', 'uamswp-degrees-programs'); ?></button>
            </div>
        </form>
    <?php } ?>

    <p class="uamswp-dp__status" role="status" data-dp-status><?php echo esc_html($uamswp_dp_count); ?></p>

    <ul class="uamswp-dp__list" <?php echo $view['heading'] !== '' ? 'aria-labelledby="'.esc_attr($uamswp_dp_id.'-heading').'"' : 'aria-label="'.esc_attr__('Programs', 'uamswp-degrees-programs').'"'; ?> data-dp-list>
        <?php foreach ($view['programs'] as $uamswp_dp_program) { ?>
            <?php
            $uamswp_dp_levels = array_map('sanitize_title', $uamswp_dp_program->levels);
            $uamswp_dp_accent = $view['accents'][$uamswp_dp_program->college] ?? 1;
            ?>
            <li class="uamswp-dp__card uamswp-dp-accent-<?php echo esc_attr((string) $uamswp_dp_accent); ?>"
                data-dp-card
                data-search="<?php echo esc_attr($uamswp_dp_program->search_text()); ?>"
                data-college="<?php echo esc_attr(sanitize_title($uamswp_dp_program->college)); ?>"
                data-levels="<?php echo esc_attr(implode(' ', $uamswp_dp_levels)); ?>"
                data-formats="<?php echo esc_attr(implode(' ', $uamswp_dp_program->formats)); ?>">
                <<?php echo esc_html($uamswp_dp_card_tag); ?> class="uamswp-dp__name" data-dp-name><?php echo esc_html($uamswp_dp_program->display_name()); ?></<?php echo esc_html($uamswp_dp_card_tag); ?>>

                <?php if ($uamswp_dp_program->college !== '' || $uamswp_dp_program->department !== '') { ?>
                    <p class="uamswp-dp__college">
                        <?php echo esc_html($uamswp_dp_program->college); ?>
                        <?php if ($uamswp_dp_program->department !== '') { ?>
                            <span class="uamswp-dp__department"><?php echo esc_html($uamswp_dp_program->department); ?></span>
                        <?php } ?>
                    </p>
                <?php } ?>

                <dl class="uamswp-dp__facts" data-dp-facts>
                    <?php if ($uamswp_dp_program->formats !== []) { ?>
                        <div class="uamswp-dp__fact">
                            <dt><?php esc_html_e('Format', 'uamswp-degrees-programs'); ?></dt>
                            <dd>
                                <ul class="uamswp-dp__formats">
                                    <?php foreach ($uamswp_dp_program->formats as $uamswp_dp_format) { ?>
                                        <li><?php echo $uamswp_dp_icon($uamswp_dp_format); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup from this file.?><?php echo esc_html(Program::FORMATS[$uamswp_dp_format]); ?></li>
                                    <?php } ?>
                                </ul>
                            </dd>
                        </div>
                    <?php } ?>
                    <?php if ($uamswp_dp_program->levels !== []) { ?>
                        <div class="uamswp-dp__fact">
                            <dt><?php esc_html_e('Level', 'uamswp-degrees-programs'); ?></dt>
                            <dd><?php echo esc_html(implode(', ', $uamswp_dp_program->levels)); ?></dd>
                        </div>
                    <?php } ?>
                    <?php if ($uamswp_dp_program->locations !== []) { ?>
                        <div class="uamswp-dp__fact">
                            <dt><?php esc_html_e('Location', 'uamswp-degrees-programs'); ?></dt>
                            <dd><?php echo esc_html(implode(', ', $uamswp_dp_program->locations)); ?></dd>
                        </div>
                    <?php } ?>
                </dl>

                <?php if ($uamswp_dp_program->description !== '' || $uamswp_dp_program->url !== '') { ?>
                    <div class="uamswp-dp__details" data-dp-details>
                        <?php if ($uamswp_dp_program->description !== '') { ?>
                            <div class="uamswp-dp__description"><?php echo wp_kses_post(wpautop($uamswp_dp_program->description)); ?></div>
                        <?php } ?>
                        <?php if ($uamswp_dp_program->url !== '') { ?>
                            <p class="uamswp-dp__cta-wrap">
                                <a class="uamswp-dp__cta" href="<?php echo esc_url($uamswp_dp_program->url); ?>">
                                    <?php
                                    /* translators: %s: program name with its credential, such as Nursing (BSN). */
                                    echo esc_html(sprintf(__('Visit the %s program page', 'uamswp-degrees-programs'), $uamswp_dp_program->display_name()));
                            ?>
                                </a>
                            </p>
                        <?php } ?>
                    </div>
                <?php } ?>
            </li>
        <?php } ?>
    </ul>

    <div class="uamswp-dp__empty" data-dp-empty hidden>
        <p><?php esc_html_e('No programs match your search and filters.', 'uamswp-degrees-programs'); ?></p>
        <button type="button" class="uamswp-dp__reset has-background has-text-color" data-dp-reset><?php esc_html_e('Reset filters', 'uamswp-degrees-programs'); ?></button>
    </div>

    <dialog class="uamswp-dp__dialog" aria-labelledby="<?php echo esc_attr($uamswp_dp_id.'-dialog-title'); ?>" data-dp-dialog>
        <div class="uamswp-dp__dialog-inner">
            <button type="button" class="uamswp-dp__close has-background has-text-color" data-dp-close>
                <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                <span class="uamswp-dp__visually-hidden"><?php esc_html_e('Close', 'uamswp-degrees-programs'); ?></span>
            </button>
            <h2 class="uamswp-dp__dialog-title" id="<?php echo esc_attr($uamswp_dp_id.'-dialog-title'); ?>" tabindex="-1" data-dp-dialog-title></h2>
            <div class="uamswp-dp__dialog-body" data-dp-dialog-body></div>
        </div>
    </dialog>
</div>
