<?php

/**
 * Display style: compact list.
 *
 * One row per item: its name and a one-line summary of its group and
 * facts. Without JavaScript each row also shows its description and link; with
 * it, the name opens the details window, as in the cards style.
 *
 * Variables: $view, from Block::render().
 *
 * @var array{id: string, items: list<Item>, columns: list<Column>, groups: list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>, options_label: string, noun: array{singular: string, plural: string}, heading: string, heading_level: int, hide_heading: bool, description: string, background: string, more: array{intro: string, text: string, url: string, description: string}|null, theme_buttons: bool, show_filters: bool, filters_width: string, wrapper_attributes: string} $view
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

$uamswp_fl_item_tag = $uamswp_fl_card_tag;
?>
    <ul class="uamswp-fl__list uamswp-fl__list--rows" aria-labelledby="<?php echo esc_attr($uamswp_fl_id.'-heading'); ?>" data-fl-list>
        <?php foreach ($view['items'] as $uamswp_fl_item) { ?>
            <?php require __DIR__.'/parts/row.php'; ?>
        <?php } ?>
    </ul>
<?php
require __DIR__.'/parts/footer.php';
