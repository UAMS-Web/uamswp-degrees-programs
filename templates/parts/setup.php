<?php

/**
 * Shared setup for every style: IDs, heading levels, the format icons and the status strings.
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

$uamswp_dp_id = $view['id'];
$uamswp_dp_total = count($view['programs']);
$uamswp_dp_heading_tag = 'h'.$view['heading_level'];
// With the UAMS 2020 theme, buttons take its Bootstrap classes; elsewhere the plugin's own styles apply.
// On a vivid background with the band's colors, the outline button is the theme's white one.
$uamswp_dp_button = $view['theme_buttons'] ? ' btn btn-outline-'.($view['on_color'] ? 'white' : 'primary') : '';
$uamswp_dp_button_solid = $view['theme_buttons'] ? ' btn btn-primary' : '';
$uamswp_dp_card_tag = 'h'.min(6, $view['heading_level'] + 1);
/*
 * Delivery format icons, matched to a value by its slug, wherever the value
 * shows: a filter choice or a card fact. Decorative: each one sits beside its
 * visible text, so every SVG is aria-hidden and the text carries the meaning.
 */
$uamswp_dp_icons = [
    'on-campus' => '<path d="M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6"/>',
    'in-person' => '<path d="M3 21h18M5 21V10l7-5 7 5v11M9 21v-6h6v6"/>',
    'online' => '<rect x="4" y="5" width="16" height="11" rx="1"/><path d="M2 19h20"/>',
    'hybrid' => '<path d="M4 7h11l-3-3M20 17H9l3 3"/>',
];
$uamswp_dp_icon = static fn (string $value): string => isset($uamswp_dp_icons[sanitize_title($value)])
    ? '<svg class="uamswp-dp__icon" aria-hidden="true" focusable="false" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">'.$uamswp_dp_icons[sanitize_title($value)].'</svg>'
    : '';

/* translators: %d: number of programs. */
$uamswp_dp_count = sprintf(_n('%d program', '%d programs', $uamswp_dp_total, 'uamswp-degrees-programs'), $uamswp_dp_total);

$uamswp_dp_strings = [
    /* translators: 1: number of programs shown, 2: total number of programs. */
    'showing' => __('Showing %1$d of %2$d programs', 'uamswp-degrees-programs'),
    /* translators: %d: total number of programs. */
    'all' => __('Showing all %d programs', 'uamswp-degrees-programs'),
    'details' => __('details', 'uamswp-degrees-programs'),
];
