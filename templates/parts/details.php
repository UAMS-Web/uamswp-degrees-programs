<?php

/**
 * A program's description and program page link, which the details window shows.
 *
 * Included by a style template inside Block::render_template()'s closure, so
 * it reads the template's variables and sets more of its own.
 *
 * @var array{id: string, programs: list<Program>, columns: list<Column>, groups: list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>, options_label: string, group_by: string, accents: array<string, int>, heading: string, heading_level: int, hide_heading: bool, description: string, background: string, on_color: bool, more: array{intro: string, text: string, url: string, description: string}|null, theme_buttons: bool, show_filters: bool, wrapper_attributes: string} $view
 */

declare(strict_types=1);
use UAMSWeb\DegreesPrograms\Column;
use UAMSWeb\DegreesPrograms\Program;

defined('ABSPATH') || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

/**
 * @var Program $uamswp_dp_program
 * @var string $uamswp_dp_button_solid
 */
?>
                <?php if ($uamswp_dp_program->description !== '' || $uamswp_dp_program->url !== '') { ?>
                    <div class="uamswp-dp__details" data-dp-details>
                        <?php if ($uamswp_dp_program->description !== '') { ?>
                            <div class="uamswp-dp__description"><?php echo wp_kses_post(wpautop($uamswp_dp_program->description)); ?></div>
                        <?php } ?>
                        <?php if ($uamswp_dp_program->url !== '') { ?>
                            <p class="uamswp-dp__cta-wrap">
                                <a class="uamswp-dp__cta<?php echo esc_attr($uamswp_dp_button_solid); ?>" href="<?php echo esc_url($uamswp_dp_program->url); ?>">
                                    <?php
                                    /* translators: %s: program name with its credential, such as Nursing (BSN). */
                                    echo esc_html(sprintf(__('Visit the %s program page', 'uamswp-degrees-programs'), $uamswp_dp_program->display_name()));
                            ?>
                                </a>
                            </p>
                        <?php } ?>
                    </div>
                <?php } ?>
