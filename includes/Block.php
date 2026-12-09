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
     * The order program levels are listed in the filter; any other level follows, alphabetically.
     *
     * A method rather than a constant so that the list is code a test can cover.
     *
     * @return list<string>
     */
    public static function level_order(): array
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
        ];

        wp_add_inline_script(
            self::EDITOR_HANDLE,
            'window.uamswpDegreesPrograms = '.wp_json_encode($data).';',
            'before'
        );

        wp_set_script_translations(self::EDITOR_HANDLE, 'uamswp-degrees-programs', dirname(UAMSWP_DEGREES_PROGRAMS_FILE).'/languages');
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

        $parsed = ProgramParser::parse($table['data'], $table['rows']);

        if ($parsed['missing'] !== []) {
            return self::notice(__('This table has no "Program Name" column. Import the Degrees and Programs Excel template, keeping its header row.', 'uamswp-degrees-programs'));
        }

        $style = Styles::get(is_string($attributes['displayStyle'] ?? null) ? $attributes['displayStyle'] : Styles::DEFAULT);

        if (! is_readable($style['template'])) {
            return self::notice(__('The chosen display style\'s template is missing.', 'uamswp-degrees-programs'));
        }

        $programs = $parsed['programs'];
        $facets = self::facets($programs);
        $level = is_numeric($attributes['headingLevel'] ?? null) ? (int) $attributes['headingLevel'] : null;

        $view = [
            'id' => wp_unique_id('uamswp-dp-'),
            'programs' => $programs,
            'facets' => $facets,
            'accents' => self::accents($facets['colleges']),
            'heading' => is_string($attributes['heading'] ?? null) ? trim($attributes['heading']) : '',
            'heading_level' => $level === null ? 2 : max(2, min(5, $level)),
            'show_filters' => ! isset($attributes['showFilters']) || $attributes['showFilters'],
            'wrapper_attributes' => get_block_wrapper_attributes(['class' => 'uamswp-dp']),
        ];

        return self::render_template($style['template'], $view);
    }

    /**
     * The values the filters offer, each list in display order.
     *
     * @param  list<Program>  $programs
     * @return array{levels: list<string>, colleges: list<string>, formats: list<string>}
     */
    public static function facets(array $programs): array
    {
        $levels = [];
        $colleges = [];
        $formats = [];

        foreach ($programs as $program) {
            $levels = array_merge($levels, $program->levels);
            $formats = array_merge($formats, $program->formats);

            if ($program->college !== '') {
                $colleges[] = $program->college;
            }
        }

        // usort() and sort() renumber the keys array_unique() leaves gaps in.
        $levels = array_unique($levels);
        $order = self::level_order();
        usort($levels, static function (string $a, string $b) use ($order): int {
            $rank_a = array_search($a, $order, true);
            $rank_b = array_search($b, $order, true);

            return [$rank_a === false ? PHP_INT_MAX : $rank_a, $a] <=> [$rank_b === false ? PHP_INT_MAX : $rank_b, $b];
        });

        $colleges = array_unique($colleges);
        sort($colleges, SORT_NATURAL | SORT_FLAG_CASE);

        // Formats keep the template's column order.
        $formats = array_values(array_intersect(array_keys(Program::formats()), $formats));

        return ['levels' => $levels, 'colleges' => $colleges, 'formats' => $formats];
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
