<?php

/**
 * Shared closing for every style: the empty state, the details window and the wrapper's end.
 *
 * Included by a style template inside Block::render_template()'s closure, so
 * it reads the template's variables and sets more of its own.
 *
 * @var array{id: string, programs: list<Program>, columns: list<Column>, groups: list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>, options_label: string, group_by: string, accents: array<string, int>, heading: string, heading_level: int, show_filters: bool, wrapper_attributes: string} $view
 */

declare(strict_types=1);
use UAMSWeb\DegreesPrograms\Column;
use UAMSWeb\DegreesPrograms\Program;

defined('ABSPATH') || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

/**
 * @var string $uamswp_dp_id
 */
?>
    <div class="uamswp-dp__empty" data-dp-empty hidden>
        <p><?php esc_html_e('No programs match your search and filters.', 'uamswp-degrees-programs'); ?></p>
        <button type="button" class="uamswp-dp__reset has-background has-text-color" data-dp-reset><?php esc_html_e('Reset filters', 'uamswp-degrees-programs'); ?></button>
    </div>

    <dialog class="uamswp-dp__dialog" aria-labelledby="<?php echo esc_attr($uamswp_dp_id.'-dialog-title'); ?>" data-dp-dialog>
        <div class="uamswp-dp__dialog-inner">
            <button type="button" class="uamswp-dp__close has-background has-text-color" data-dp-close>
                <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                <span class="uamswp-dp__visually-hidden"><?php esc_html_e('Close', 'uamswp-degrees-programs'); ?></span>
            </button>
            <h2 class="uamswp-dp__dialog-title" id="<?php echo esc_attr($uamswp_dp_id.'-dialog-title'); ?>" tabindex="-1" data-dp-dialog-title></h2>
            <div class="uamswp-dp__dialog-body" data-dp-dialog-body></div>
        </div>
    </dialog>
</div>
