<?php

/**
 * Test doubles for TablePress and WP_Error, for the Unit suite, which loads no WordPress.
 *
 * The double has the surface the plugin calls on TablePress 3.5.1:
 * `TablePress::$model_table` and its `load_all()`, `load()` and `table_exists()`.
 * A test sets `TablePress::$model_table` to a model holding its tables, or to null
 * for "TablePress is not active" (the real property is unset until TablePress loads).
 * The model records each call, so a test can check what was asked for.
 */

declare(strict_types=1);

if (! class_exists('WP_Error')) {
    class WP_Error
    {
        public function __construct(private string $code = '', private string $message = '', private mixed $data = '') {}

        public function get_error_code(): string
        {
            return $this->code;
        }

        public function get_error_message(): string
        {
            return $this->message;
        }

        public function get_error_data(): mixed
        {
            return $this->data;
        }
    }
}

if (! class_exists('TablePress')) {
    class TablePress
    {
        public static ?TablePress_Table_Model $model_table = null;
    }

    class TablePress_Table_Model
    {
        /** @var list<array{string, list<mixed>}> */
        public array $calls = [];

        /**
         * @param  array<int|string, mixed>  $tables  Tables keyed by ID (PHP stores a numeric ID as an integer key); a WP_Error stands for a table that fails to load.
         */
        public function __construct(private array $tables = []) {}

        /**
         * @return string[]
         */
        public function load_all(bool $prime_meta_cache = true, bool $run_filter = true): array
        {
            $this->calls[] = ['load_all', [$prime_meta_cache, $run_filter]];

            return array_map(strval(...), array_keys($this->tables));
        }

        /**
         * Like TablePress, leaves out `data` unless asked for it, and `options` and `visibility` likewise.
         *
         * @return array<string, mixed>|WP_Error
         */
        public function load(string $table_id, bool $load_data = true, bool $load_options_visibility = true): array|WP_Error
        {
            $this->calls[] = ['load', [$table_id, $load_data, $load_options_visibility]];
            $table = $this->tables[$table_id] ?? new WP_Error;

            if ($table instanceof WP_Error) {
                return $table;
            }

            if (! $load_data) {
                unset($table['data']);
            }

            if (! $load_options_visibility) {
                unset($table['visibility'], $table['options']);
            }

            return $table;
        }

        public function table_exists(string $table_id): bool
        {
            $this->calls[] = ['table_exists', [$table_id]];

            return array_key_exists($table_id, $this->tables);
        }
    }
}
