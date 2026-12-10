<?php

declare(strict_types=1);

namespace UAMSWeb\DegreesPrograms;

defined('ABSPATH') || exit;

/**
 * How the block joins the UAMS 2020 theme's block system.
 *
 * The theme's blocks share one frame: a `section.uams-module.alignfull` with
 * a `bg-*` class, a centered H2 module title, an optional lead paragraph and
 * an optional "more" footer. The theme's CSS supplies the padding, the
 * spacing between adjacent modules, the white and gray alternation of the
 * Auto background, and white text on the vivid colors, all keyed to those
 * classes. This class holds the settings that map onto them.
 */
final class Module
{
    /**
     * The background a block gets when none is set, or when the saved one is not offered.
     */
    public const DEFAULT_BACKGROUND = 'bg-auto';

    /**
     * The panel style a block gets when none is set, or when the saved one is not offered.
     */
    public const DEFAULT_PANEL_STYLE = 'band';

    /**
     * The theme's Marketing Landing Page template, which allows only a fixed list of blocks.
     */
    public const MARKETING_TEMPLATE = 'templates/marketing.php';

    /**
     * The background choices, class => label, in the theme's own order.
     *
     * The classes are the theme's, so Auto alternates with the theme's blocks
     * and each color matches theirs. Without the theme they style nothing.
     *
     * @return array<string, string>
     */
    public static function backgrounds(): array
    {
        return [
            'bg-auto' => __('Auto', 'uamswp-degrees-programs'),
            'bg-white' => __('White', 'uamswp-degrees-programs'),
            'bg-gray' => __('Gray', 'uamswp-degrees-programs'),
            'bg-red' => __('Red', 'uamswp-degrees-programs'),
            'bg-black' => __('Black', 'uamswp-degrees-programs'),
            'bg-blue' => __('Blue', 'uamswp-degrees-programs'),
            'bg-green' => __('Green', 'uamswp-degrees-programs'),
            'bg-teal' => __('Teal', 'uamswp-degrees-programs'),
            'bg-eggplant' => __('Eggplant', 'uamswp-degrees-programs'),
            'bg-orange' => __('Orange', 'uamswp-degrees-programs'),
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
     * How the filters and programs sit on a vivid background, value => label.
     *
     * Band color: they take the band's own color, with white text. Darker
     * shade: a darker shade of the band. White panel: a white panel, with
     * the colors used on a light background. Each keeps WCAG 2.1 AA contrast
     * on every vivid color; on a light background none of them applies.
     *
     * @return array<string, string>
     */
    public static function panel_styles(): array
    {
        return [
            'band' => __('Band color', 'uamswp-degrees-programs'),
            'shade' => __('Darker shade', 'uamswp-degrees-programs'),
            'white' => __('White panel', 'uamswp-degrees-programs'),
        ];
    }

    /**
     * The panel style to render: the saved one when it is offered, else Band color.
     */
    public static function panel_style(mixed $value): string
    {
        return is_string($value) && array_key_exists($value, self::panel_styles()) ? $value : self::DEFAULT_PANEL_STYLE;
    }

    /**
     * Whether a background is one of the light ones, where text stays dark.
     *
     * Every other choice is a vivid color with white text.
     */
    public static function is_light(string $background): bool
    {
        return in_array($background, ['bg-auto', 'bg-white', 'bg-gray'], true);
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
        return (bool) apply_filters('uamswp_degrees_programs_theme_buttons', function_exists('uams_register_blocks'));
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
        $templates = apply_filters('uamswp_degrees_programs_allowed_templates', [self::MARKETING_TEMPLATE]);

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
