<?php

/**
 * A program's description and program page link, which the details window shows.
 *
 * Included by a style template inside Block::render_template()'s closure, so
 * it reads the template's variables and sets more of its own.
 *
 * @var array{id: string, programs: list<Item>, columns: list<Column>, groups: list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>, options_label: string, accents: array<string, int>, heading: string, heading_level: int, hide_heading: bool, description: string, background: string, more: array{intro: string, text: string, url: string, description: string}|null, theme_buttons: bool, show_filters: bool, wrapper_attributes: string} $view
 */

declare(strict_types=1);
use UAMSWeb\FilteredList\Column;
use UAMSWeb\FilteredList\Item;

defined('ABSPATH') || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

/**
 * @var Item $uamswp_fl_item
 * @var string $uamswp_fl_button_solid
 */
?>
                <?php if ($uamswp_fl_item->description !== '' || $uamswp_fl_item->url !== '') { ?>
                    <div class="uamswp-fl__details" data-fl-details>
                        <?php if ($uamswp_fl_item->description !== '') { ?>
                            <div class="uamswp-fl__description"><?php echo wp_kses_post(wpautop($uamswp_fl_item->description)); ?></div>
                        <?php } ?>
                        <?php if ($uamswp_fl_item->url !== '') { ?>
                            <p class="uamswp-fl__cta-wrap">
                                <a class="uamswp-fl__cta<?php echo esc_attr($uamswp_fl_button_solid); ?>" href="<?php echo esc_url($uamswp_fl_item->url); ?>">
                                    <?php
                                    /* translators: %s: program name with its credential, such as Nursing (BSN). */
                                    echo esc_html(sprintf(__('Visit the %s program page', 'uamswp-filtered-list'), $uamswp_fl_item->display_name()));
                            ?>
                                </a>
                            </p>
                        <?php } ?>
                    </div>
                <?php } ?>
