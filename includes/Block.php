<?php

/**
 * The Degrees and Programs block: registration, editor data and rendering.
 *
 * The block is dynamic. It saves only its settings (which table, which style,
 * the heading) and builds its markup on every request from the table's
 * current data, so an updated TablePress table shows on the page without the
 * page being edited.
 */

declare(strict_types=1);

namespace UAMSWeb\DegreesPrograms;

defined('ABSPATH') || exit;

final class Block
{
    /** The block's name, as block.json declares it. */
    public const NAME = 'uamswp/degrees-programs';

    /** The editor script's handle, which WordPress derives from the block name and the `editorScript` field. */
    public const EDITOR_HANDLE = 'uamswp-degrees-programs-editor-script';

    /**
     * A filter group with more choices than this is a dropdown instead of a list of checkboxes.
     *
     * A method rather than a constant so that the limit is code a test can cover.
     */
    public static function max_checkboxes(): int
    {
        return 8;
    }

    /**
     * Choices that are listed first, in this order, in any filter that has them; any other choice follows, alphabetically.
     *
     * A method rather than a constant so that the list is code a test can cover.
     *
     * @return list<string>
     */
    public static function choice_order(): array
    {
        return ['Undergraduate', 'Graduate', 'Professional', 'Certificate'];
    }

    /**
     * Register the block from its block.json, with the PHP render callback.
     */
    public static function register(): void
    {
        register_block_type(
            dirname(UAMSWP_DEGREES_PROGRAMS_FILE).'/blocks/degrees-programs',
            ['render_callback' => [self::class, 'render']]
        );

        // block.json gives a file stylesheet no version of its own, so WordPress would version it
        // by the WordPress release. Version it by file time, so a changed stylesheet is never served stale.
        foreach (['style' => 'style.css', 'editor-style' => 'editor.css'] as $suffix => $file) {
            $handle = 'uamswp-degrees-programs-'.$suffix;
            $path = dirname(UAMSWP_DEGREES_PROGRAMS_FILE).'/blocks/degrees-programs/'.$file;

            if (isset(wp_styles()->registered[$handle]) && is_readable($path)) {
                wp_styles()->registered[$handle]->ver = (string) filemtime($path);
            }
        }
    }

    /**
     * Hand the editor script the list of tables and styles it offers in its pickers.
     */
    public static function editor_data(): void
    {
        $styles = [];

        foreach (Styles::all() as $slug => $style) {
            $styles[] = ['value' => $slug, 'label' => $style['label']];
        }

        $data = [
            'tablepressActive' => TablePressSource::is_available(),
            'tables' => TablePressSource::list_tables(),
            'styles' => $styles,
            'importUrl' => admin_url('admin.php?page=tablepress_import'),
            'roles' => self::role_labels(),
            'backgrounds' => self::options(Module::backgrounds()),
            'panelStyles' => self::options(Module::panel_styles()),
        ];

        wp_add_inline_script(
            self::EDITOR_HANDLE,
            'window.uamswpDegreesPrograms = '.wp_json_encode($data).';',
            'before'
        );

        wp_set_script_translations(self::EDITOR_HANDLE, 'uamswp-degrees-programs', dirname(UAMSWP_DEGREES_PROGRAMS_FILE).'/languages');
    }

    /**
     * Each column role and its name in the editor's Columns panel, in Column::roles() order.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function role_labels(): array
    {
        $labels = [
            Column::NAME => __('Program name', 'uamswp-degrees-programs'),
            Column::CREDENTIAL => __('Credential, after the name', 'uamswp-degrees-programs'),
            Column::COLLEGE => __('College (dropdown filter)', 'uamswp-degrees-programs'),
            Column::DEPARTMENT => __('Department, after the college', 'uamswp-degrees-programs'),
            Column::FILTER => __('Filter, and show on the card', 'uamswp-degrees-programs'),
            Column::FACT => __('Show on the card only', 'uamswp-degrees-programs'),
            Column::OPTION => __('Yes/no option in the shared group', 'uamswp-degrees-programs'),
            Column::DESCRIPTION => __('Description', 'uamswp-degrees-programs'),
            Column::URL => __('Program page link', 'uamswp-degrees-programs'),
            Column::KEYWORDS => __('Search keywords, not shown', 'uamswp-degrees-programs'),
            Column::HIDDEN => __('Do not use', 'uamswp-degrees-programs'),
        ];

        return array_map(static fn (string $role): array => ['value' => $role, 'label' => $labels[$role]], Column::roles());
    }

    /**
     * Build the block's markup.
     *
     * A block that cannot show programs (TablePress inactive, no table chosen,
     * a table with no Program Name column) prints a notice for people who can
     * edit the page and nothing for visitors.
     *
     * @param  array<string, mixed>  $attributes
     */
    public static function render(array $attributes): string
    {
        $table_id = is_scalar($attributes['tableId'] ?? null) ? sanitize_text_field((string) $attributes['tableId']) : '';

        if (! TablePressSource::is_available()) {
            return self::notice(__('The Degrees and Programs block needs the TablePress plugin to be active.', 'uamswp-degrees-programs'));
        }

        if ($table_id === '') {
            return self::notice(__('Choose a TablePress table in the Degrees and Programs block settings.', 'uamswp-degrees-programs'));
        }

        $table = TablePressSource::load($table_id);

        if ($table === null) {
            /* translators: %s: TablePress table ID. */
            return self::notice(sprintf(__('TablePress table %s could not be loaded. It may have been deleted.', 'uamswp-degrees-programs'), $table_id));
        }

        $roles = is_array($attributes['columns'] ?? null) ? $attributes['columns'] : [];
        $parsed = ProgramParser::parse($table['data'], $table['rows'], $roles);

        if ($parsed['missing'] !== []) {
            return self::notice(__('This table has no program name column. Choose the column that holds the program names under Columns in the block settings.', 'uamswp-degrees-programs'));
        }

        $style = Styles::get(is_string($attributes['displayStyle'] ?? null) ? $attributes['displayStyle'] : Styles::DEFAULT);

        if (! is_readable($style['template'])) {
            return self::notice(__('The chosen display style\'s template is missing.', 'uamswp-degrees-programs'));
        }

        $programs = $parsed['programs'];
        $options_label = is_string($attributes['optionsLabel'] ?? null) ? trim($attributes['optionsLabel']) : '';
        $options_label = $options_label === '' ? __('Format', 'uamswp-degrees-programs') : $options_label;
        $groups = self::groups($programs, $parsed['columns'], $options_label);
        $level = is_numeric($attributes['headingLevel'] ?? null) ? (int) $attributes['headingLevel'] : null;
        $id = wp_unique_id('uamswp-dp-');
        $heading = is_string($attributes['heading'] ?? null) ? trim($attributes['heading']) : '';
        $background = Module::background($attributes['backgroundColor'] ?? null);
        $anchor = is_string($attributes['anchor'] ?? null) ? sanitize_html_class($attributes['anchor']) : '';
        $panel_style = Module::panel_style($attributes['panelStyle'] ?? null);
        // White text on the band's colors applies only on a vivid background, and not with the white panel.
        $on_color = ! Module::is_light($background) && $panel_style !== 'white';
        $classes = ['uamswp-dp', 'uams-module', 'alignfull', $background];

        if ($on_color) {
            $classes[] = 'uamswp-dp--panels-'.$panel_style;
        }

        if (($attributes['outlines'] ?? true) === false) {
            $classes[] = 'uamswp-dp--no-outlines';
        }

        $wrapper = [
            'class' => implode(' ', $classes),
            'aria-labelledby' => $id.'-heading',
        ];

        if ($anchor !== '') {
            $wrapper['id'] = $anchor;
        }

        $view = [
            'id' => $id,
            'programs' => $programs,
            'columns' => $parsed['columns'],
            'groups' => $groups,
            'options_label' => $options_label,
            'group_by' => is_string($attributes['groupBy'] ?? null) ? $attributes['groupBy'] : '',
            'accents' => self::accents(self::colleges($programs)),
            // The heading is required: the section is labelled by it. An empty one falls back to a hidden "Programs".
            'heading' => $heading === '' ? __('Programs', 'uamswp-degrees-programs') : $heading,
            'heading_level' => $level === null ? 2 : max(2, min(5, $level)),
            'hide_heading' => $heading === '' || ($attributes['hideHeading'] ?? false) === true,
            'description' => is_string($attributes['description'] ?? null) ? trim($attributes['description']) : '',
            'background' => $background,
            'on_color' => $on_color,
            'more' => Module::more($attributes),
            'theme_buttons' => Module::theme_buttons(),
            'show_filters' => ! isset($attributes['showFilters']) || $attributes['showFilters'],
            'wrapper_attributes' => get_block_wrapper_attributes($wrapper),
        ];

        return self::render_template($style['template'], $view);
    }

    /**
     * The filter groups, in display order: the college dropdown first, then one group per filter
     * column in column order, then the yes/no options as one group where the first
     * yes/no column stands. A group with fewer than two choices is left out.
     *
     * @param  list<Program>  $programs
     * @param  list<Column>  $columns
     * @return list<array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}>
     */
    public static function groups(array $programs, array $columns, string $options_label): array
    {
        $groups = [];
        $options_done = false;

        foreach ($columns as $column) {
            if ($column->role === Column::COLLEGE) {
                array_unshift($groups, self::group('college', $column->label, 'select', 'college', '', self::colleges($programs)));
            } elseif ($column->role === Column::FILTER) {
                $choices = [];

                foreach ($programs as $program) {
                    $choices = array_merge($choices, $program->values_for($column->key));
                }

                $choices = self::sort_choices(array_unique($choices));
                $groups[] = self::group('f-'.$column->key, $column->label, count($choices) > self::max_checkboxes() ? 'select' : 'checkbox', 'values', $column->key, $choices);
            } elseif ($column->role === Column::OPTION && ! $options_done) {
                $options_done = true;
                $offered = array_merge([], ...array_map(static fn (Program $program): array => $program->options, $programs));
                $choices = [];

                foreach ($columns as $option) {
                    if ($option->role === Column::OPTION && in_array($option->label, $offered, true)) {
                        $choices[] = $option->label;
                    }
                }

                $groups[] = self::group('options', $options_label, 'checkbox', 'options', '', $choices);
            }
        }

        return array_values(array_filter($groups, static fn (array $group): bool => count($group['choices']) > 1));
    }

    /**
     * The values a program has in one filter group.
     *
     * @param  array{source: string, key: string, ...}  $group
     * @return list<string>
     */
    public static function program_choices(Program $program, array $group): array
    {
        return match ($group['source']) {
            'college' => $program->college === '' ? [] : [$program->college],
            'options' => $program->options,
            default => $program->values_for($group['key']),
        };
    }

    /**
     * What a card shows under the program's name, in column order: each filter and
     * fact column the program has a value in, and its yes/no options as one fact
     * where the first yes/no column stands.
     *
     * @param  list<Column>  $columns
     * @return list<array{label: string, values: list<string>}>
     */
    public static function facts(Program $program, array $columns, string $options_label): array
    {
        $facts = [];
        $options_done = false;

        foreach ($columns as $column) {
            if (in_array($column->role, [Column::FILTER, Column::FACT], true) && $program->values_for($column->key) !== []) {
                $facts[] = ['label' => $column->label, 'values' => $program->values_for($column->key)];
            } elseif ($column->role === Column::OPTION && ! $options_done) {
                $options_done = true;

                if ($program->options !== []) {
                    $facts[] = ['label' => $options_label, 'values' => $program->options];
                }
            }
        }

        return $facts;
    }

    /**
     * A program's values in one column, whatever the column's role.
     *
     * Roles that hold no value to group or list by (name, description, link,
     * keywords, not used) give none.
     *
     * @return list<string>
     */
    public static function column_values(Program $program, Column $column): array
    {
        $single = match ($column->role) {
            Column::COLLEGE => $program->college,
            Column::CREDENTIAL => $program->credential,
            Column::DEPARTMENT => $program->department,
            default => '',
        };

        return match ($column->role) {
            Column::FILTER, Column::FACT => $program->values_for($column->key),
            Column::OPTION => in_array($column->label, $program->options, true) ? [$column->label] : [],
            default => $single === '' ? [] : [$single],
        };
    }

    /**
     * The programs in sections for the grouped list: one per value of the grouping
     * column, in filter-choice order, with programs that have no value last under
     * "Other". A program with several values is listed under its first. The
     * grouping column is the one keyed $group_by, or the college column when that is
     * empty or names no column; with neither, all programs form one unnamed section.
     *
     * @param  list<Program>  $programs
     * @param  list<Column>  $columns
     * @return list<array{id: string, label: string, programs: list<Program>}>
     */
    public static function sections(array $programs, array $columns, string $group_by): array
    {
        $column = null;

        foreach ($columns as $candidate) {
            if ($candidate->key === $group_by || ($column === null && $candidate->role === Column::COLLEGE)) {
                $column = $candidate;
            }
        }

        if ($column === null) {
            return [['id' => 'section-1', 'label' => '', 'programs' => $programs]];
        }

        $by_label = [];
        $other = [];

        foreach ($programs as $program) {
            $label = self::column_values($program, $column)[0] ?? '';

            if ($label === '') {
                $other[] = $program;
            } else {
                $by_label[$label][] = $program;
            }
        }

        $sections = [];

        foreach (self::sort_choices(array_map(strval(...), array_keys($by_label))) as $index => $label) {
            $sections[] = ['id' => 'section-'.($index + 1), 'label' => $label, 'programs' => $by_label[$label]];
        }

        if ($other !== []) {
            $sections[] = ['id' => 'section-'.(count($sections) + 1), 'label' => __('Other', 'uamswp-degrees-programs'), 'programs' => $other];
        }

        return $sections;
    }

    /**
     * The programs in sections by the first letter of their name, for the A to Z
     * index. A name that starts with anything but a letter goes under "#", first.
     *
     * @param  list<Program>  $programs
     * @return list<array{id: string, label: string, programs: list<Program>}>
     */
    public static function letters(array $programs): array
    {
        $by_letter = [];

        foreach ($programs as $program) {
            $first = mb_strtoupper(mb_substr($program->name, 0, 1));
            $by_letter[preg_match('/^\p{L}$/u', $first) === 1 ? $first : '#'][] = $program;
        }

        uksort($by_letter, static fn (string $a, string $b): int => [$a !== '#', $a] <=> [$b !== '#', $b]);

        $sections = [];

        foreach ($by_letter as $letter => $list) {
            $sections[] = ['id' => 'letter-'.(count($sections) + 1), 'label' => $letter, 'programs' => $list];
        }

        return $sections;
    }

    /**
     * The table's columns after Program, in column order: the college, the
     * department, each filter and fact column, and the yes/no options as one
     * column where the first yes/no column stands.
     *
     * @param  list<Column>  $columns
     * @return list<array{key: string, label: string}>
     */
    public static function table_headers(array $columns, string $options_label): array
    {
        $headers = [];
        $options_done = false;

        foreach ($columns as $column) {
            if (in_array($column->role, [Column::COLLEGE, Column::DEPARTMENT], true)) {
                $headers[] = ['key' => $column->role, 'label' => $column->label];
            } elseif (in_array($column->role, [Column::FILTER, Column::FACT], true)) {
                $headers[] = ['key' => $column->key, 'label' => $column->label];
            } elseif ($column->role === Column::OPTION && ! $options_done) {
                $options_done = true;
                $headers[] = ['key' => 'options', 'label' => $options_label];
            }
        }

        return $headers;
    }

    /**
     * A program's text in one table column from table_headers().
     */
    public static function table_cell(Program $program, string $key): string
    {
        return match ($key) {
            Column::COLLEGE => $program->college,
            Column::DEPARTMENT => $program->department,
            'options' => implode(', ', $program->options),
            default => implode(', ', $program->values_for($key)),
        };
    }

    /**
     * The one-line summary under a program in the compact list: its college,
     * then each fact's values, separated by vertical bars.
     *
     * @param  list<Column>  $columns
     */
    public static function summary(Program $program, array $columns, string $options_label): string
    {
        $parts = $program->college === '' ? [] : [$program->college];

        foreach (self::facts($program, $columns, $options_label) as $fact) {
            $parts[] = implode(', ', $fact['values']);
        }

        return implode(' | ', $parts);
    }

    /**
     * The attributes view.js filters a program's element by, escaped for HTML:
     * `data-dp-card`, its search text, and its values in each filter group.
     *
     * @param  list<array{source: string, key: string, ...}>  $groups
     */
    public static function item_attributes(Program $program, array $groups): string
    {
        $attributes = 'data-dp-card data-search="'.esc_attr($program->search_text()).'"';

        foreach ($groups as $index => $group) {
            $attributes .= ' data-dp-g-'.$index.'="'.esc_attr(implode(' ', array_map(sanitize_title(...), self::program_choices($program, $group)))).'"';
        }

        return $attributes;
    }

    /**
     * The colleges, in alphabetical order.
     *
     * @param  list<Program>  $programs
     * @return list<string>
     */
    public static function colleges(array $programs): array
    {
        $colleges = array_unique(array_filter(array_map(static fn (Program $program): string => $program->college, $programs), static fn (string $college): bool => $college !== ''));
        sort($colleges, SORT_NATURAL | SORT_FLAG_CASE);

        return $colleges;
    }

    /**
     * Give each college an accent color number, in college order, cycling through the
     * seven accents the stylesheet defines (`.uamswp-dp-accent-1` to `-7`).
     *
     * @param  list<string>  $colleges
     * @return array<string, int>
     */
    public static function accents(array $colleges): array
    {
        $accents = [];

        foreach ($colleges as $index => $college) {
            $accents[$college] = ($index % 7) + 1;
        }

        return $accents;
    }

    /**
     * Value and label pairs for an editor select, from a value => label map.
     *
     * @param  array<string, string>  $choices
     * @return list<array{value: string, label: string}>
     */
    private static function options(array $choices): array
    {
        return array_map(
            static fn (string $value, string $label): array => ['value' => $value, 'label' => $label],
            array_keys($choices),
            $choices
        );
    }

    /**
     * Sort filter choices: those in choice_order() first, in that order, then the rest alphabetically.
     *
     * @param  array<array-key, string>  $choices
     * @return list<string>
     */
    private static function sort_choices(array $choices): array
    {
        $order = self::choice_order();
        usort($choices, static function (string $a, string $b) use ($order): int {
            $rank_a = array_search($a, $order, true);
            $rank_b = array_search($b, $order, true);

            return [$rank_a === false ? PHP_INT_MAX : $rank_a, mb_strtolower($a)] <=> [$rank_b === false ? PHP_INT_MAX : $rank_b, mb_strtolower($b)];
        });

        return $choices;
    }

    /**
     * One filter group's description.
     *
     * @param  list<string>  $choices
     * @return array{id: string, label: string, control: string, source: string, key: string, choices: list<string>}
     */
    private static function group(string $id, string $label, string $control, string $source, string $key, array $choices): array
    {
        return ['id' => $id, 'label' => $label, 'control' => $control, 'source' => $source, 'key' => $key, 'choices' => $choices];
    }

    /**
     * Print a style's template into a string, with the view's values as its variables.
     *
     * @param  array<string, mixed>  $view
     */
    private static function render_template(string $template, array $view): string
    {
        ob_start();
        (static function (string $__template, array $view): void {
            include $__template;
        })($template, $view);
        $output = ob_get_clean();

        // ob_get_clean() returns false only when no buffer is open, and ob_start() above always opens one.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        return is_string($output) ? $output : '';
    }

    /**
     * A notice for people who can edit, and nothing for visitors.
     */
    private static function notice(string $message): string
    {
        if (! current_user_can('edit_posts')) {
            return '';
        }

        return '<div class="uamswp-dp-notice" role="note"><p>'.esc_html($message).'</p></div>';
    }
}
