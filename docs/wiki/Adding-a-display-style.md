The block ships five display styles. A style is a PHP template that receives the parsed programs, so a new look needs no change to the parsing or the editor.

| Style | Template | What it shows |
| --- | --- | --- |
| Cards with filters | `templates/cards.php` | A card per program with its facts; the name opens the details window. |
| Grouped list | `templates/grouped.php` | A heading per value of the grouping column (the college unless the editor picks another under **Group by**), jump links to each group, and a compact row per program. |
| Compact list | `templates/list.php` | A row per program: its name and one line of its college and facts. The name opens the details window. |
| Sortable table | `templates/table.php` | A row per program and a column per college, department, filter and fact column. Each header sorts its column. Below 48em of block width the rows stack, each cell labeled by its column. |
| A to Z index | `templates/az.php` | A heading per first letter of the program names, with jump links to the letters in use. |

Every style uses the shared partials in `templates/parts/`: `setup.php`, `header.php` (heading, filters, result count), `facts.php`, `details.php`, `row.php` (the compact row) and `footer.php` (empty state and details window).

## In this plugin

1. Copy the closest template to a new file in `templates/` and change its markup. Keep the `parts/` includes, so the filters, result count and details window stay the same.
2. Add the style to `Styles::all()` in `includes/Styles.php`, with a label and the template path.
3. Add its CSS to `blocks/degrees-programs/style.css`, scoped to a class the template puts on its wrapper.
4. If it filters or opens a window, reuse the `data-dp-*` attributes; `view.js` works on any template that uses them. `Block::item_attributes()` writes a program's `data-dp-card`, search text and filter values. An element with `data-dp-section` hides when no program in it matches, and so does the jump link carrying `data-dp-jump` with that section's ID. A table with `data-dp-table` sorts by the `data-dp-sort` buttons in its header.
5. For what a card shows, `Block::facts()` returns each fact's label and values in column order.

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
| `columns` | A list of `Column` objects in table order, each with its `key`, `label` and `role`. |
| `groups` | The filter groups, in display order. Each has an `id`, a `label`, a `control` (`select` or `checkbox`) and its `choices`. `Block::program_choices()` gives a program's values in a group. |
| `options_label` | The name of the yes/no options group, such as Format. |
| `group_by` | The column key the editor chose under **Group by**, or empty for the college. `Block::sections()` and `Block::letters()` split the programs into headed sections. |
| `accents` | Accent color number (1 to 7) for each college. |
| `heading`, `heading_level` | The heading text (may be empty) and its level, 2 to 5. |
| `show_filters` | Whether the editor turned filters on. |
| `wrapper_attributes` | The block wrapper's attributes from `get_block_wrapper_attributes()`. |

Escape everything a template prints: `esc_html()` for text, `esc_url()` for the program URL, and `wp_kses_post()` for the description.

## Keep it accessible

A new style must meet the same bar as the cards. [Accessibility](Accessibility.md) lists what that means and how to check it.
