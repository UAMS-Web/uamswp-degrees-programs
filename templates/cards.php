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
 * @var array{id: string, programs: list<Program>, columns: list<Column>, groups: list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>, options_label: string, group_by: string, accents: array<string, int>, heading: string, heading_level: int, hide_heading: bool, description: string, background: string, on_color: bool, more: array{intro: string, text: string, url: string, description: string}|null, theme_buttons: bool, show_filters: bool, wrapper_attributes: string} $view
 */

declare(strict_types=1);

use UAMSWeb\DegreesPrograms\Block;
use UAMSWeb\DegreesPrograms\Column;
use UAMSWeb\DegreesPrograms\Program;

defined('ABSPATH') || exit;

// Block::render_template() includes this file inside a closure, so these variables are local, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

require __DIR__.'/parts/setup.php';

/**
 * Set by parts/setup.php.
 *
 * @var string $uamswp_dp_id
 * @var string $uamswp_dp_card_tag
 * @var Closure(string): string $uamswp_dp_icon
 */
require __DIR__.'/parts/header.php';
?>
    <ul class="uamswp-dp__list" aria-labelledby="<?php echo esc_attr($uamswp_dp_id.'-heading'); ?>" data-dp-list>
        <?php foreach ($view['programs'] as $uamswp_dp_program) { ?>
            <?php $uamswp_dp_accent = $view['accents'][$uamswp_dp_program->college] ?? 1; ?>
            <li class="uamswp-dp__card uamswp-dp-accent-<?php echo esc_attr((string) $uamswp_dp_accent); ?>" <?php echo Block::item_attributes($uamswp_dp_program, $view['groups']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- item_attributes() escapes each value.?>>
                <<?php echo esc_html($uamswp_dp_card_tag); ?> class="uamswp-dp__name" data-dp-name><?php echo esc_html($uamswp_dp_program->display_name()); ?></<?php echo esc_html($uamswp_dp_card_tag); ?>>

                <?php if ($uamswp_dp_program->college !== '' || $uamswp_dp_program->department !== '') { ?>
                    <p class="uamswp-dp__college">
                        <?php echo esc_html($uamswp_dp_program->college); ?>
                        <?php if ($uamswp_dp_program->department !== '') { ?>
                            <span class="uamswp-dp__department"><?php echo esc_html($uamswp_dp_program->department); ?></span>
                        <?php } ?>
                    </p>
                <?php } ?>

                <?php $uamswp_dp_facts_hidden = false; ?>
                <?php require __DIR__.'/parts/facts.php'; ?>
                <?php require __DIR__.'/parts/details.php'; ?>
            </li>
        <?php } ?>
    </ul>
<?php
require __DIR__.'/parts/footer.php';
