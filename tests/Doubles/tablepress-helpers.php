<?php

/**
 * Helpers for tests that need the TablePress double.
 *
 * Tests call these instead of the double directly: PHPStan analyzes tests against
 * the stub of TablePress' real API (tests/stubs/tablepress.php), and reads this
 * file for its signatures only, so the double's extra surface stays out of view.
 */

declare(strict_types=1);

require_once __DIR__.'/TablePress.php';

/**
 * Make TablePress active, holding these tables.
 *
 * @param  array<int|string, mixed>  $tables  Tables keyed by ID (PHP stores a numeric ID as an integer key); a WP_Error stands for a table that fails to load.
 */
function uamswp_dp_tablepress_install(array $tables = []): void
{
    TablePress::$model_table = new TablePress_Table_Model($tables);
}

/**
 * Make TablePress inactive, as before it loads its table model.
 */
function uamswp_dp_tablepress_remove(): void
{
    TablePress::$model_table = null;
}

/**
 * The calls made to the table model since it was installed.
 *
 * @return list<array{string, list<mixed>}>
 */
function uamswp_dp_tablepress_calls(): array
{
    return TablePress::$model_table?->calls ?? [];
}
