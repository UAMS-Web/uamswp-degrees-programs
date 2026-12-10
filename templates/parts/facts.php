<?php

/**
 * A program's facts as a definition list. The compact styles print it hidden, for the details window to show.
 *
 * Included by a style template inside Block::render_template()'s closure, so
 * it reads the template's variables.
 *
 * @var array{id: string, programs: list<Program>, columns: list<Column>, groups: list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>, options_label: string, group_by: string, accents: array<string, int>, heading: string, heading_level: int, hide_heading: bool, description: string, background: string, on_color: bool, more: array{intro: string, text: string, url: string, description: string}|null, theme_buttons: bool, show_filters: bool, wrapper_attributes: string} $view
 * @var Program $uamswp_dp_program
 * @var Closure(string): string $uamswp_dp_icon
 * @var bool $uamswp_dp_facts_hidden
 */

declare(strict_types=1);

use UAMSWeb\DegreesPrograms\Block;
use UAMSWeb\DegreesPrograms\Column;
use UAMSWeb\DegreesPrograms\Program;

defined('ABSPATH') || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
                <?php $uamswp_dp_facts = Block::facts($uamswp_dp_program, $view['columns'], $view['options_label']); ?>
                <?php if ($uamswp_dp_facts !== []) { ?>
                    <dl class="uamswp-dp__facts" data-dp-facts<?php echo $uamswp_dp_facts_hidden ? ' hidden' : ''; ?>>
                        <?php foreach ($uamswp_dp_facts as $uamswp_dp_fact) { ?>
                            <div class="uamswp-dp__fact">
                                <dt><?php echo esc_html($uamswp_dp_fact['label']); ?></dt>
                                <?php if (implode('', array_map($uamswp_dp_icon, $uamswp_dp_fact['values'])) !== '') { ?>
                                    <dd>
                                        <ul class="uamswp-dp__formats">
                                            <?php foreach ($uamswp_dp_fact['values'] as $uamswp_dp_value) { ?>
                                                <li><?php echo $uamswp_dp_icon($uamswp_dp_value); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup from this file.?><?php echo esc_html($uamswp_dp_value); ?></li>
                                            <?php } ?>
                                        </ul>
                                    </dd>
                                <?php } else { ?>
                                    <dd><?php echo esc_html(implode(', ', $uamswp_dp_fact['values'])); ?></dd>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </dl>
                <?php } ?>
