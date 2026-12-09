The block ships one display style, **Cards with filters**. A style is a PHP template that receives the parsed programs, so a new look needs no change to the parsing or the editor.

## In this plugin

1. Copy `templates/cards.php` to a new file in `templates/`, such as `templates/table.php`, and change its markup.
2. Add the style to `Styles::all()` in `includes/Styles.php`, with a label and the template path.
3. Add its CSS to `blocks/degrees-programs/style.css`, scoped to a class the template puts on its wrapper.
4. If it filters or opens a window, reuse the `data-dp-*` attributes from the cards template; `view.js` works on any template that uses them.

## From a theme or another plugin

```php
add_filter('uamswp_degrees_programs_styles', static function (array $styles): array {
    $styles['compact-list'] = [
        'label' => __('Compact list', 'my-theme'),
        'template' => get_theme_file_path('degrees-programs/compact-list.php'),
    ];

    return $styles;
});
```

Entries without a `label` and a `template` are dropped, and the cards style is always kept as the fallback.

## What a template receives

A single `$view` array:

| Key | Contents |
| --- | --- |
| `id` | A unique ID for this block on the page, for `id` and `aria-*` attributes. |
| `programs` | A list of `Program` objects, sorted by name. |
| `facets` | `levels`, `colleges` and `formats` in use, in display order, for building filters. |
| `accents` | Accent color number (1 to 7) for each college. |
| `heading`, `heading_level` | The heading text (may be empty) and its level, 2 to 5. |
| `show_filters` | Whether the editor turned filters on. |
| `wrapper_attributes` | The block wrapper's attributes from `get_block_wrapper_attributes()`. |

Escape everything a template prints: `esc_html()` for text, `esc_url()` for the program URL, and `wp_kses_post()` for the description.

## Keep it accessible

A new style must meet the same bar as the cards. [Accessibility](Accessibility.md) lists what that means and how to check it.
