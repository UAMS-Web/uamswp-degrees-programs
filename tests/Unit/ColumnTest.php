<?php

/**
 * UAMSWeb\DegreesPrograms\Column: pure PHP, no WordPress.
 *
 * @see includes/Column.php
 */

declare(strict_types=1);

use UAMSWeb\DegreesPrograms\Column;

it('lists every role in the order the editor shows them', function (): void {
    expect(Column::roles())->toBe(['name', 'credential', 'college', 'department', 'filter', 'fact', 'option', 'description', 'url', 'keywords', 'hidden']);
});

it('lists the roles only one column may hold', function (): void {
    expect(Column::single_roles())->toBe(['name', 'credential', 'college', 'department', 'description', 'url', 'keywords']);
});
