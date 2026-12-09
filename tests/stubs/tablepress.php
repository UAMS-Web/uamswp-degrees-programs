<?php

/**
 * The part of TablePress' API the plugin calls, for static analysis only.
 *
 * TablePress is a required plugin, not a Composer dependency, so PHPStan has
 * no copy of it. These signatures follow TablePress 3.5.1
 * (`classes/class-tablepress.php` and `models/model-table.php`). Never loaded
 * at run time.
 */

declare(strict_types=1);

class TablePress
{
    public static TablePress_Table_Model $model_table;
}

class TablePress_Table_Model
{
    /**
     * @return string[] Table IDs.
     */
    public function load_all(bool $prime_meta_cache = true, bool $run_filter = true): array
    {
        return [];
    }

    /**
     * @return array<string, mixed>|WP_Error
     */
    public function load(string $table_id, bool $load_data = true, bool $load_options_visibility = true)
    {
        return [];
    }

    public function table_exists(string $table_id): bool
    {
        return false;
    }
}
