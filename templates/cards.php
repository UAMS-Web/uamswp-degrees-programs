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
 * @var array{id: string, programs: list<Item>, columns: list<Column>, groups: list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>, options_label: string, accents: array<string, int>, heading: string, heading_level: int, hide_heading: bool, description: string, background: string, more: array{intro: string, text: string, url: string, description: string}|null, theme_buttons: bool, show_filters: bool, wrapper_attributes: string} $view
 */

declare(strict_types=1);

use UAMSWeb\FilteredList\Block;
use UAMSWeb\FilteredList\Column;
use UAMSWeb\FilteredList\Item;

defined('ABSPATH') || exit;

// Block::render_template() includes this file inside a closure, so these variables are local, not globals.
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

require __DIR__.'/parts/setup.php';

/**
 * Set by parts/setup.php.
 *
 * @var string $uamswp_fl_id
 * @var string $uamswp_fl_card_tag
 * @var Closure(string): string $uamswp_fl_icon
 */
require __DIR__.'/parts/header.php';
?>
    <ul class="uamswp-fl__list" aria-labelledby="<?php echo esc_attr($uamswp_fl_id.'-heading'); ?>" data-fl-list>
        <?php foreach ($view['items'] as $uamswp_fl_item) { ?>
            <?php $uamswp_fl_accent = $view['accents'][$uamswp_fl_item->group] ?? 1; ?>
            <li class="uamswp-fl__card uamswp-fl-accent-<?php echo esc_attr((string) $uamswp_fl_accent); ?>" <?php echo Block::item_attributes($uamswp_fl_item, $view['groups']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- item_attributes() escapes each value.?>>
                <<?php echo esc_html($uamswp_fl_card_tag); ?> class="uamswp-fl__name" data-fl-name><?php echo esc_html($uamswp_fl_item->display_name()); ?></<?php echo esc_html($uamswp_fl_card_tag); ?>>

                <?php if ($uamswp_fl_item->group !== '' || $uamswp_fl_item->subgroup !== '') { ?>
                    <p class="uamswp-fl__group">
                        <?php echo esc_html($uamswp_fl_item->group); ?>
                        <?php if ($uamswp_fl_item->subgroup !== '') { ?>
                            <span class="uamswp-fl__subgroup"><?php echo esc_html($uamswp_fl_item->subgroup); ?></span>
                        <?php } ?>
                    </p>
                <?php } ?>

                <?php $uamswp_fl_facts_hidden = false; ?>
                <?php require __DIR__.'/parts/facts.php'; ?>
                <?php require __DIR__.'/parts/details.php'; ?>
            </li>
        <?php } ?>
    </ul>
<?php
require __DIR__.'/parts/footer.php';
