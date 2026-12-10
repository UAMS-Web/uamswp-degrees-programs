<?php

/**
 * Shared closing for every style: the empty state, the link to more, the details window and the wrapper's end.
 *
 * Included by a style template inside Block::render_template()'s closure, so
 * it reads the template's variables and sets more of its own.
 *
 * @var array{id: string, programs: list<Program>, columns: list<Column>, groups: list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>, options_label: string, accents: array<string, int>, heading: string, heading_level: int, hide_heading: bool, description: string, background: string, more: array{intro: string, text: string, url: string, description: string}|null, theme_buttons: bool, show_filters: bool, wrapper_attributes: string} $view
 */

declare(strict_types=1);
use UAMSWeb\DegreesPrograms\Column;
use UAMSWeb\DegreesPrograms\Program;

defined('ABSPATH') || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

/**
 * @var string $uamswp_dp_id
 * @var string $uamswp_dp_button
 */
?>
    <div class="uamswp-dp__empty" data-dp-empty hidden>
        <?php if ($view['groups'] === []) { ?>
            <p><?php esc_html_e('No programs match your search.', 'uamswp-degrees-programs'); ?></p>
            <button type="button" class="uamswp-dp__reset<?php echo esc_attr($uamswp_dp_button); ?>" data-dp-reset><?php esc_html_e('Clear search', 'uamswp-degrees-programs'); ?></button>
        <?php } else { ?>
            <p><?php esc_html_e('No programs match your search and filters.', 'uamswp-degrees-programs'); ?></p>
            <button type="button" class="uamswp-dp__reset<?php echo esc_attr($uamswp_dp_button); ?>" data-dp-reset><?php esc_html_e('Reset filters', 'uamswp-degrees-programs'); ?></button>
        <?php } ?>
    </div>
    </div>
    </div>

    <?php if ($view['more'] !== null) { ?>
        <div class="col-12 more uamswp-dp__more">
            <?php if ($view['more']['intro'] !== '') { ?>
                <p class="lead"><?php echo esc_html($view['more']['intro']); ?></p>
            <?php } ?>
            <div class="cta-container">
                <a href="<?php echo esc_url($view['more']['url']); ?>" class="uamswp-dp__more-link<?php echo $view['theme_buttons'] ? ' btn btn-outline-primary' : ''; ?>"<?php echo $view['more']['description'] !== '' ? ' aria-describedby="'.esc_attr($uamswp_dp_id.'-more').'"' : ''; ?>><?php echo esc_html($view['more']['text']); ?></a>
                <?php if ($view['more']['description'] !== '') { ?>
                    <span class="uamswp-dp__visually-hidden" id="<?php echo esc_attr($uamswp_dp_id.'-more'); ?>"><?php echo esc_html($view['more']['description']); ?></span>
                <?php } ?>
            </div>
        </div>
    <?php } ?>
</div>
</div>

    <dialog class="uamswp-dp__dialog" aria-labelledby="<?php echo esc_attr($uamswp_dp_id.'-dialog-title'); ?>" data-dp-dialog>
        <div class="uamswp-dp__dialog-inner uamswp-dp__surface">
            <button type="button" class="uamswp-dp__close has-background has-text-color" data-dp-close>
                <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                <span class="uamswp-dp__visually-hidden"><?php esc_html_e('Close', 'uamswp-degrees-programs'); ?></span>
            </button>
            <h2 class="uamswp-dp__dialog-title" id="<?php echo esc_attr($uamswp_dp_id.'-dialog-title'); ?>" tabindex="-1" data-dp-dialog-title></h2>
            <div class="uamswp-dp__dialog-body" data-dp-dialog-body></div>
        </div>
    </dialog>
</section>
