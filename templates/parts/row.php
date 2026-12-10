<?php

/**
 * One program as a compact row: its name, a one-line summary, and, hidden for
 * the details window, its college, facts, description and link. Used by the
 * compact list, the grouped list and the A to Z index.
 *
 * Included by a style template inside Block::render_template()'s closure, so
 * it reads the template's variables.
 *
 * @var array{id: string, programs: list<Program>, columns: list<Column>, groups: list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>, options_label: string, group_by: string, accents: array<string, int>, heading: string, heading_level: int, hide_heading: bool, description: string, background: string, on_color: bool, more: array{intro: string, text: string, url: string, description: string}|null, theme_buttons: bool, show_filters: bool, wrapper_attributes: string} $view
 * @var Program $uamswp_dp_program
 * @var string $uamswp_dp_item_tag
 * @var Closure(string): string $uamswp_dp_icon
 */

declare(strict_types=1);

use UAMSWeb\DegreesPrograms\Block;
use UAMSWeb\DegreesPrograms\Column;
use UAMSWeb\DegreesPrograms\Program;

defined('ABSPATH') || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

$uamswp_dp_accent = $view['accents'][$uamswp_dp_program->college] ?? 1;
$uamswp_dp_summary = Block::summary($uamswp_dp_program, $view['columns'], $view['options_label']);
$uamswp_dp_facts_hidden = true;
?>
<li class="uamswp-dp__row uamswp-dp-accent-<?php echo esc_attr((string) $uamswp_dp_accent); ?>" <?php echo Block::item_attributes($uamswp_dp_program, $view['groups']); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- item_attributes() escapes each value.?>>
    <<?php echo esc_html($uamswp_dp_item_tag); ?> class="uamswp-dp__name" data-dp-name><?php echo esc_html($uamswp_dp_program->display_name()); ?></<?php echo esc_html($uamswp_dp_item_tag); ?>>
    <?php if ($uamswp_dp_summary !== '') { ?>
        <p class="uamswp-dp__summary"><?php echo esc_html($uamswp_dp_summary); ?></p>
    <?php } ?>
    <?php if ($uamswp_dp_program->college !== '' || $uamswp_dp_program->department !== '') { ?>
        <p class="uamswp-dp__college" hidden>
            <?php echo esc_html($uamswp_dp_program->college); ?>
            <?php if ($uamswp_dp_program->department !== '') { ?>
                <span class="uamswp-dp__department"><?php echo esc_html($uamswp_dp_program->department); ?></span>
            <?php } ?>
        </p>
    <?php } ?>
    <?php require __DIR__.'/facts.php'; ?>
    <?php require __DIR__.'/details.php'; ?>
</li>
