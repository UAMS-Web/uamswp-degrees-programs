<?php

/**
 * One program as a compact row: its name, a one-line summary, and, hidden for
 * the details window, its college, facts, description and link. Used by the
 * compact list.
 *
 * Included by a style template inside Block::render_template()'s closure, so
 * it reads the template's variables.
 *
 * @var array{id: string, programs: list<Item>, columns: list<Column>, groups: list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>, options_label: string, accents: array<string, int>, heading: string, heading_level: int, hide_heading: bool, description: string, background: string, more: array{intro: string, text: string, url: string, description: string}|null, theme_buttons: bool, show_filters: bool, wrapper_attributes: string} $view
 * @var Item $uamswp_fl_item
 * @var string $uamswp_fl_item_tag
 * @var Closure(string): string $uamswp_fl_icon
 */

declare(strict_types=1);

use UAMSWeb\FilteredList\Block;
use UAMSWeb\FilteredList\Column;
use UAMSWeb\FilteredList\Item;

defined('ABSPATH') || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$uamswp_fl_accent = $view['accents'][$uamswp_fl_item->group] ?? 1;
$uamswp_fl_summary = Block::summary($uamswp_fl_item, $view['columns'], $view['options_label']);
$uamswp_fl_facts_hidden = true;
?>
<li class="uamswp-fl__row uamswp-fl-accent-<?php echo esc_attr((string) $uamswp_fl_accent); ?>" <?php echo Block::item_attributes($uamswp_fl_item, $view['groups']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- item_attributes() escapes each value.?>>
    <<?php echo esc_html($uamswp_fl_item_tag); ?> class="uamswp-fl__name" data-fl-name><?php echo esc_html($uamswp_fl_item->display_name()); ?></<?php echo esc_html($uamswp_fl_item_tag); ?>>
    <?php if ($uamswp_fl_summary !== '') { ?>
        <p class="uamswp-fl__summary"><?php echo esc_html($uamswp_fl_summary); ?></p>
    <?php } ?>
    <?php if ($uamswp_fl_item->group !== '' || $uamswp_fl_item->subgroup !== '') { ?>
        <p class="uamswp-fl__group" hidden>
            <?php echo esc_html($uamswp_fl_item->group); ?>
            <?php if ($uamswp_fl_item->subgroup !== '') { ?>
                <span class="uamswp-fl__subgroup"><?php echo esc_html($uamswp_fl_item->subgroup); ?></span>
            <?php } ?>
        </p>
    <?php } ?>
    <?php require __DIR__.'/facts.php'; ?>
    <?php require __DIR__.'/details.php'; ?>
</li>
