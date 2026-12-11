<?php

/**
 * Shared closing for every style: the empty state, the link to more, the details window and the wrapper's end.
 *
 * Included by a style template inside Block::render_template()'s closure, so
 * it reads the template's variables and sets more of its own.
 *
 * @var array{id: string, items: list<Item>, columns: list<Column>, groups: list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>, options_label: string, noun: array{singular: string, plural: string}, heading: string, heading_level: int, hide_heading: bool, description: string, background: string, more: array{intro: string, text: string, url: string, description: string}|null, theme_buttons: bool, show_filters: bool, filters_width: string, wrapper_attributes: string} $view
 */

declare(strict_types=1);
use UAMSWeb\FilteredList\Column;
use UAMSWeb\FilteredList\Item;

defined('ABSPATH') || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound

/**
 * @var string $uamswp_fl_id
 * @var string $uamswp_fl_button
 * @var string $uamswp_fl_plural
 */
?>
    <div class="uamswp-fl__empty" data-fl-empty hidden>
        <?php if ($view['groups'] === []) { ?>
            <p><?php /* translators: %s: the block's plural noun, such as programs. */ echo esc_html(sprintf(__('No %s match your search.', 'uamswp-filtered-list'), $uamswp_fl_plural)); ?></p>
            <button type="button" class="uamswp-fl__reset<?php echo esc_attr($uamswp_fl_button); ?>" data-fl-reset><?php esc_html_e('Clear search', 'uamswp-filtered-list'); ?></button>
        <?php } else { ?>
            <p><?php /* translators: %s: the block's plural noun, such as programs. */ echo esc_html(sprintf(__('No %s match your search and filters.', 'uamswp-filtered-list'), $uamswp_fl_plural)); ?></p>
            <button type="button" class="uamswp-fl__reset<?php echo esc_attr($uamswp_fl_button); ?>" data-fl-reset><?php esc_html_e('Reset filters', 'uamswp-filtered-list'); ?></button>
        <?php } ?>
    </div>
    </div>
    </div>

    <?php if ($view['more'] !== null) { ?>
        <div class="col-12 more uamswp-fl__more">
            <?php if ($view['more']['intro'] !== '') { ?>
                <p class="lead"><?php echo esc_html($view['more']['intro']); ?></p>
            <?php } ?>
            <div class="cta-container">
                <a href="<?php echo esc_url($view['more']['url']); ?>" class="uamswp-fl__more-link<?php echo $view['theme_buttons'] ? ' btn btn-outline-primary' : ''; ?>"<?php echo $view['more']['description'] !== '' ? ' aria-describedby="'.esc_attr($uamswp_fl_id.'-more').'"' : ''; ?>><?php echo esc_html($view['more']['text']); ?></a>
                <?php if ($view['more']['description'] !== '') { ?>
                    <span class="uamswp-fl__visually-hidden" id="<?php echo esc_attr($uamswp_fl_id.'-more'); ?>"><?php echo esc_html($view['more']['description']); ?></span>
                <?php } ?>
            </div>
        </div>
    <?php } ?>
</div>
</div>

    <dialog class="uamswp-fl__dialog" aria-labelledby="<?php echo esc_attr($uamswp_fl_id.'-dialog-title'); ?>" data-fl-dialog>
        <div class="uamswp-fl__dialog-inner uamswp-fl__surface">
            <button type="button" class="uamswp-fl__close has-background has-text-color" data-fl-close>
                <svg aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M6 6l12 12M18 6L6 18"/></svg>
                <span class="uamswp-fl__visually-hidden"><?php esc_html_e('Close', 'uamswp-filtered-list'); ?></span>
            </button>
            <h2 class="uamswp-fl__dialog-title" id="<?php echo esc_attr($uamswp_fl_id.'-dialog-title'); ?>" tabindex="-1" data-fl-dialog-title></h2>
            <div class="uamswp-fl__dialog-body" data-fl-dialog-body></div>
        </div>
    </dialog>
</section>
