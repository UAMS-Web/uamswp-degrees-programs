<?php

/**
 * Display style: compact list.
 *
 * One row per program: its name and a one-line summary of its college and
 * facts. Without JavaScript each row also shows its description and link; with
 * it, the name opens the details window, as in the cards style.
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

$uamswp_dp_item_tag = $uamswp_dp_card_tag;
?>
    <ul class="uamswp-dp__list uamswp-dp__list--rows" aria-labelledby="<?php echo esc_attr($uamswp_dp_id.'-heading'); ?>" data-dp-list>
        <?php foreach ($view['programs'] as $uamswp_dp_program) { ?>
            <?php require __DIR__.'/parts/row.php'; ?>
        <?php } ?>
    </ul>
<?php
require __DIR__.'/parts/footer.php';
