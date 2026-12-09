<?php

/**
 * A display style template for tests: prints the file it was included as and the view it received, as JSON.
 *
 * Block::render() includes a template inside a closure that passes `$__template` and `$view`.
 * Programs are printed by their display name.
 *
 * @var string $__template
 * @var array<string, mixed> $view
 */

declare(strict_types=1);
use UAMSWeb\DegreesPrograms\Program;

$view['programs'] = array_map(static fn (Program $program): string => $program->display_name(), $view['programs']);

echo json_encode(['template' => basename($__template), 'view' => $view]);
