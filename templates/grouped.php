<?php

/**
 * Display style: grouped list.
 *
 * A heading per value of the grouping column (the college, unless the editor
 * chose another column), with jump links to each group. Filtering hides a group
 * with no matching program and its jump link.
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

$uamswp_dp_sections = Block::sections($view['programs'], $view['columns'], $view['group_by']);
$uamswp_dp_section_tag = $uamswp_dp_card_tag;
$uamswp_dp_item_tag = 'h'.min(6, $view['heading_level'] + 2);
$uamswp_dp_named = array_values(array_filter($uamswp_dp_sections, static fn (array $section): bool => $section['label'] !== ''));
?>
    <?php if (count($uamswp_dp_named) > 1) { ?>
        <nav class="uamswp-dp__jump" aria-label="<?php echo esc_attr(__('Jump to a group', 'uamswp-degrees-programs')); ?>">
            <ul>
                <?php foreach ($uamswp_dp_named as $uamswp_dp_section) { ?>
                    <li data-dp-jump="<?php echo esc_attr($uamswp_dp_id.'-'.$uamswp_dp_section['id']); ?>"><a href="#<?php echo esc_attr($uamswp_dp_id.'-'.$uamswp_dp_section['id']); ?>"><?php echo esc_html($uamswp_dp_section['label']); ?></a></li>
                <?php } ?>
            </ul>
        </nav>
    <?php } ?>

    <div class="uamswp-dp__sections" data-dp-list>
        <?php foreach ($uamswp_dp_sections as $uamswp_dp_section) { ?>
            <?php $uamswp_dp_section_id = $uamswp_dp_id.'-'.$uamswp_dp_section['id']; ?>
            <section class="uamswp-dp__section" id="<?php echo esc_attr($uamswp_dp_section_id); ?>" data-dp-section <?php echo $uamswp_dp_section['label'] !== '' ? 'aria-labelledby="'.esc_attr($uamswp_dp_section_id.'-title').'"' : 'aria-label="'.esc_attr__('Programs', 'uamswp-degrees-programs').'"'; ?>>
                <?php if ($uamswp_dp_section['label'] !== '') { ?>
                    <<?php echo esc_html($uamswp_dp_section_tag); ?> class="uamswp-dp__section-title" id="<?php echo esc_attr($uamswp_dp_section_id.'-title'); ?>"><?php echo esc_html($uamswp_dp_section['label']); ?></<?php echo esc_html($uamswp_dp_section_tag); ?>>
                <?php } ?>
                <ul class="uamswp-dp__list uamswp-dp__list--rows">
                    <?php foreach ($uamswp_dp_section['programs'] as $uamswp_dp_program) { ?>
                        <?php require __DIR__.'/parts/row.php'; ?>
                    <?php } ?>
                </ul>
            </section>
        <?php } ?>
    </div>
<?php
require __DIR__.'/parts/footer.php';
