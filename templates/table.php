<?php

/**
 * Display style: sortable table.
 *
 * A row per program and a column per college, department, filter and fact
 * column. Each column header holds a sort button; view.js sorts the rows and
 * sets `aria-sort`. The program name links to its page. Below 48em of block
 * width each row stacks, its cells labeled by their column; the explicit ARIA roles keep the
 * table's semantics when CSS changes its display.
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

$uamswp_dp_headers = Block::table_headers($view['columns'], $view['options_label']);
$uamswp_dp_svg = static fn (string $modifier, string $path): string => '<svg class="uamswp-dp__sort-icon uamswp-dp__sort-icon--'.$modifier.'" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="'.$path.'"/></svg>';
// The sort order is announced from aria-sort; the icons only show it.
$uamswp_dp_sort_icon = $uamswp_dp_svg('none', 'M8 9l4-4 4 4M16 15l-4 4-4-4').$uamswp_dp_svg('asc', 'M8 14l4-4 4 4').$uamswp_dp_svg('desc', 'M16 10l-4 4-4-4');
?>
    <div class="uamswp-dp__table-wrap">
        <table class="uamswp-dp__table" role="table" aria-labelledby="<?php echo esc_attr($uamswp_dp_id.'-heading'); ?>" data-dp-list data-dp-table>
            <thead role="rowgroup">
                <tr role="row">
                    <th scope="col" role="columnheader"><button type="button" class="uamswp-dp__sort has-background has-text-color" data-dp-sort="0"><?php esc_html_e('Program', 'uamswp-degrees-programs'); ?><?php echo $uamswp_dp_sort_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup from this file.?></button></th>
                    <?php foreach ($uamswp_dp_headers as $uamswp_dp_index => $uamswp_dp_header) { ?>
                        <th scope="col" role="columnheader"><button type="button" class="uamswp-dp__sort has-background has-text-color" data-dp-sort="<?php echo esc_attr((string) ($uamswp_dp_index + 1)); ?>"><?php echo esc_html($uamswp_dp_header['label']); ?><?php echo $uamswp_dp_sort_icon; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup from this file.?></button></th>
                    <?php } ?>
                </tr>
            </thead>
            <tbody role="rowgroup">
                <?php foreach ($view['programs'] as $uamswp_dp_program) { ?>
                    <tr role="row" <?php echo Block::item_attributes($uamswp_dp_program, $view['groups']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- item_attributes() escapes each value.?>>
                        <th scope="row" role="rowheader" data-label="<?php esc_attr_e('Program', 'uamswp-degrees-programs'); ?>">
                            <?php if ($uamswp_dp_program->url !== '') { ?>
                                <a href="<?php echo esc_url($uamswp_dp_program->url); ?>"><?php echo esc_html($uamswp_dp_program->display_name()); ?></a>
                            <?php } else { ?>
                                <?php echo esc_html($uamswp_dp_program->display_name()); ?>
                            <?php } ?>
                        </th>
                        <?php foreach ($uamswp_dp_headers as $uamswp_dp_header) { ?>
                            <td role="cell" data-label="<?php echo esc_attr($uamswp_dp_header['label']); ?>"><?php echo esc_html(Block::table_cell($uamswp_dp_program, $uamswp_dp_header['key'])); ?></td>
                        <?php } ?>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
<?php
require __DIR__.'/parts/footer.php';
