<?php

/**
 * An item's facts as a definition list. The compact styles print it hidden, for the details window to show.
 *
 * Included by a style template inside Block::render_template()'s closure, so
 * it reads the template's variables.
 *
 * @var array{id: string, items: list<Item>, columns: list<Column>, groups: list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>, options_label: string, noun: array{singular: string, plural: string}, heading: string, heading_level: int, hide_heading: bool, description: string, background: string, more: array{intro: string, text: string, url: string, description: string}|null, theme_buttons: bool, show_filters: bool, filters_width: string, wrapper_attributes: string} $view
 * @var Item $uamswp_fl_item
 * @var Closure(string): string $uamswp_fl_icon
 * @var bool $uamswp_fl_facts_hidden
 */

declare(strict_types=1);

use UAMSWeb\FilteredList\Block;
use UAMSWeb\FilteredList\Column;
use UAMSWeb\FilteredList\Item;

defined('ABSPATH') || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound
?>
                <?php $uamswp_fl_facts = Block::facts($uamswp_fl_item, $view['columns'], $view['options_label']); ?>
                <?php if ($uamswp_fl_facts !== []) { ?>
                    <dl class="uamswp-fl__facts" data-fl-facts<?php echo $uamswp_fl_facts_hidden ? ' hidden' : ''; ?>>
                        <?php foreach ($uamswp_fl_facts as $uamswp_fl_fact) { ?>
                            <div class="uamswp-fl__fact">
                                <dt><?php echo esc_html($uamswp_fl_fact['label']); ?></dt>
                                <?php if (implode('', array_map($uamswp_fl_icon, $uamswp_fl_fact['values'])) !== '') { ?>
                                    <dd>
                                        <ul class="uamswp-fl__formats">
                                            <?php foreach ($uamswp_fl_fact['values'] as $uamswp_fl_value) { ?>
                                                <li><?php echo $uamswp_fl_icon($uamswp_fl_value); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- fixed SVG markup from this file.?><?php echo esc_html($uamswp_fl_value); ?></li>
                                            <?php } ?>
                                        </ul>
                                    </dd>
                                <?php } else { ?>
                                    <dd><?php echo esc_html(implode(', ', $uamswp_fl_fact['values'])); ?></dd>
                                <?php } ?>
                            </div>
                        <?php } ?>
                    </dl>
                <?php } ?>
