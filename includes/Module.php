<?php

declare(strict_types=1);

namespace UAMSWeb\FilteredList;

defined('ABSPATH') || exit;

/**
 * How the block joins the UAMS 2020 theme's block system.
 *
 * The theme's blocks share one frame: a `section.uams-module.alignfull` with
 * a `bg-*` class, a centered H2 module title, an optional lead paragraph and
 * an optional "more" footer. The theme's CSS supplies the padding, the
 * spacing between adjacent modules and the white and gray alternation of
 * the Auto background, all keyed to those classes. This class holds the
 * settings that map onto them.
 */
final class Module
{
    /**
     * The background a block gets when none is set, or when the saved one is not offered.
     */
    public const DEFAULT_BACKGROUND = 'bg-auto';

    /**
     * The content width a block gets when none is set, or when the saved one is not offered.
     */
    public const DEFAULT_WIDTH = 'wide';

    /**
     * The search and filter panel's width when none is set, or when the saved one is not offered.
     */
    public const DEFAULT_FILTERS_WIDTH = 'content';

    /**
     * The theme's Marketing Landing Page template, which allows only a fixed list of blocks.
     */
    public const MARKETING_TEMPLATE = 'templates/marketing.php';

    /**
     * The background choices, class => label.
     *
     * The classes are the theme's, so Auto alternates with the theme's blocks
     * and White and Gray match theirs. Without the theme they style nothing.
     * The theme's vivid colors are not offered: every background keeps dark
     * text on a light panel.
     *
     * @return array<string, string>
     */
    public static function backgrounds(): array
    {
        return [
            'bg-white' => __('White', 'uamswp-filtered-list'),
            'bg-gray' => __('Gray', 'uamswp-filtered-list'),
            'bg-auto' => __('Auto', 'uamswp-filtered-list'),
        ];
    }

    /**
     * The background class to render: the saved one when it is offered, else Auto.
     */
    public static function background(mixed $value): string
    {
        return is_string($value) && array_key_exists($value, self::backgrounds()) ? $value : self::DEFAULT_BACKGROUND;
    }

    /**
     * The content width choices, value => label.
     *
     * The background stays full width; the content inside it stops at the
     * theme's wide or content size from its `theme.json` layout, the two
     * widths a Group block offers, with 1020px and 630px as the fallbacks.
     *
     * @return array<string, string>
     */
    public static function widths(): array
    {
        return [
            'wide' => __('Wide (1020px)', 'uamswp-filtered-list'),
            'content' => __('Content (630px)', 'uamswp-filtered-list'),
        ];
    }

    /**
     * The content width to render: the saved one when it is offered, else Wide.
     */
    public static function width(mixed $value): string
    {
        return is_string($value) && array_key_exists($value, self::widths()) ? $value : self::DEFAULT_WIDTH;
    }

    /**
     * The search and filter panel's width to render: the saved one when it is offered, else Content.
     *
     * The panel takes the same two choices as the content, and is centered
     * inside it: it can be narrower than the list, never wider, since the
     * content width holds everything in the block.
     */
    public static function filters_width(mixed $value): string
    {
        return is_string($value) && array_key_exists($value, self::widths()) ? $value : self::DEFAULT_FILTERS_WIDTH;
    }

    /**
     * What the block lists, in the singular and the plural, as visitors read it.
     *
     * Set per block ("program" and "programs", "medication" and
     * "medications"), so the search label reads "Search programs" and the
     * count "Showing 4 of 37 programs". Either form left empty falls back to
     * "item" or "items", so a block never shows half a pair.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{singular: string, plural: string}
     */
    public static function noun(array $attributes): array
    {
        $singular = self::text($attributes['itemSingular'] ?? null);
        $plural = self::text($attributes['itemPlural'] ?? null);

        if ($singular === '' || $plural === '') {
            return [
                'singular' => __('item', 'uamswp-filtered-list'),
                'plural' => __('items', 'uamswp-filtered-list'),
            ];
        }

        return ['singular' => $singular, 'plural' => $plural];
    }

    /**
     * The text with its first letter in upper case, for a noun that starts a heading.
     */
    public static function capitalize(string $text): string
    {
        return mb_strtoupper(mb_substr($text, 0, 1)).mb_substr($text, 1);
    }

    /**
     * Whether buttons should carry the theme's Bootstrap `btn` classes.
     *
     * True when the UAMS 2020 theme is active, which its
     * `uams_register_blocks()` function signals: the theme has defined it
     * since 2019, so older installs are recognized too. Elsewhere the
     * plugin's own button styles apply.
     */
    public static function theme_buttons(): bool
    {
        return (bool) apply_filters('uamswp_filtered_list_theme_buttons', function_exists('uams_register_blocks'));
    }

    /**
     * The "more" footer, or null when it is off or lacks its button text or URL.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{intro: string, text: string, url: string, description: string}|null
     */
    public static function more(array $attributes): ?array
    {
        if (($attributes['showMore'] ?? false) !== true) {
            return null;
        }

        $text = self::text($attributes['moreText'] ?? null);
        $url = esc_url_raw(self::text($attributes['moreUrl'] ?? null));

        if ($text === '' || $url === '') {
            return null;
        }

        return [
            'intro' => self::text($attributes['moreIntro'] ?? null),
            'text' => $text,
            'url' => $url,
            'description' => self::text($attributes['moreDescription'] ?? null),
        ];
    }

    /**
     * Add the block to a template's allowlist, where a theme restricts the blocks a template may use.
     *
     * The UAMS 2020 theme replaces the allowed blocks on its Marketing Landing
     * Page template with a fixed list, at priority 110. This runs after it
     * and adds the block to that list. Any other value passes through.
     *
     * @param  mixed  $allowed  Allowed block names, or true or false.
     * @param  mixed  $context  The editor context, or the post on the deprecated `allowed_block_types` filter.
     */
    public static function allow_on_templates(mixed $allowed, mixed $context): mixed
    {
        if (! is_array($allowed) || in_array(Block::NAME, $allowed, true)) {
            return $allowed;
        }

        $post = $context instanceof \WP_Post ? $context : (is_object($context) && property_exists($context, 'post') ? $context->post : null);

        if (! $post instanceof \WP_Post) {
            return $allowed;
        }

        /** @var mixed $templates */
        $templates = apply_filters('uamswp_filtered_list_allowed_templates', [self::MARKETING_TEMPLATE]);

        if (! is_array($templates) || ! in_array(get_page_template_slug($post), $templates, true)) {
            return $allowed;
        }

        $allowed[] = Block::NAME;

        return $allowed;
    }

    /**
     * Also add the block on the deprecated `allowed_block_types` filter, when a theme still uses it.
     *
     * UAMS 2020 versions before October 2026 (1.6.0 among them) set the
     * Marketing Landing Page allowlist on `allowed_block_types`, which
     * WordPress applies after `allowed_block_types_all`, so their list
     * replaces the one `allow_on_templates()` extended. Hooking it only when
     * something already does adds no deprecation notice of its own: WordPress
     * already reports the deprecated filter for the theme's callback.
     */
    public static function allow_on_legacy_templates(): void
    {
        if (has_filter('allowed_block_types') !== false) {
            add_filter('allowed_block_types', [self::class, 'allow_on_templates'], 120, 2);
        }
    }

    /**
     * A trimmed string from an attribute value, or '' when it is not a string.
     */
    private static function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }
}
