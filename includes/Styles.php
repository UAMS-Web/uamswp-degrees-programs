<?php

/**
 * The display styles the block offers.
 *
 * Each style is a template in `templates/` that receives the same variables.
 * The plugin ships five. Another style is a new template plus an entry here,
 * or a theme or plugin can add one through the
 * `uamswp_degrees_programs_styles` filter.
 */

declare(strict_types=1);

namespace UAMSWeb\DegreesPrograms;

defined('ABSPATH') || exit;

final class Styles
{
    /** The style a block uses when its saved style no longer exists. */
    public const DEFAULT = 'cards';

    /**
     * Every style, keyed by slug. The built-in cards style is always present.
     *
     * @return array<string, array{label: string, template: string}>
     */
    public static function all(): array
    {
        $builtin = self::builtin();

        /**
         * Filters the display styles the Degrees and Programs block offers.
         *
         * Each entry needs a `label` and the absolute path of its `template`.
         * Entries without both are dropped, and the built-in cards style is
         * put back if a filter removes it.
         *
         * @param  array<string, array{label: string, template: string}>  $styles  Styles keyed by slug.
         */
        $filtered = apply_filters('uamswp_degrees_programs_styles', $builtin);

        return self::valid($filtered) + [self::DEFAULT => $builtin[self::DEFAULT]];
    }

    /**
     * A style by slug, falling back to the default style.
     *
     * @return array{label: string, template: string}
     */
    public static function get(string $slug): array
    {
        $styles = self::all();

        return $styles[$slug] ?? $styles[self::DEFAULT];
    }

    /**
     * The built-in styles, in the order the editor lists them.
     *
     * @return array<string, array{label: string, template: string}>
     */
    private static function builtin(): array
    {
        $templates = dirname(UAMSWP_DEGREES_PROGRAMS_FILE).'/templates/';

        return [
            self::DEFAULT => ['label' => __('Cards with filters', 'uamswp-degrees-programs'), 'template' => $templates.'cards.php'],
            'grouped' => ['label' => __('Grouped list', 'uamswp-degrees-programs'), 'template' => $templates.'grouped.php'],
            'list' => ['label' => __('Compact list', 'uamswp-degrees-programs'), 'template' => $templates.'list.php'],
            'table' => ['label' => __('Sortable table', 'uamswp-degrees-programs'), 'template' => $templates.'table.php'],
            'az' => ['label' => __('A to Z index', 'uamswp-degrees-programs'), 'template' => $templates.'az.php'],
        ];
    }

    /**
     * Keep only well-formed entries from what a filter returned, which could be anything.
     *
     * @return array<string, array{label: string, template: string}>
     */
    private static function valid(mixed $styles): array
    {
        $valid = [];

        if (! is_array($styles)) {
            return $valid;
        }

        foreach ($styles as $slug => $style) {
            if (is_string($slug) && is_array($style) && is_string($style['label'] ?? null) && is_string($style['template'] ?? null)) {
                $valid[$slug] = ['label' => $style['label'], 'template' => $style['template']];
            }
        }

        return $valid;
    }
}
