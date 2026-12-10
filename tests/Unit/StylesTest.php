<?php

/**
 * UAMSWeb\DegreesPrograms\Styles, with WordPress mocked.
 *
 * @see includes/Styles.php
 */

declare(strict_types=1);

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use UAMSWeb\DegreesPrograms\Styles;

beforeEach(function (): void {
    Functions\when('__')->returnArg();
});

it('offers the three built-in styles, cards first', function (): void {
    $templates = dirname(UAMSWP_DEGREES_PROGRAMS_FILE).'/templates/';

    expect(Styles::all())->toBe([
        'cards' => ['label' => 'Cards with filters', 'template' => $templates.'cards.php'],
        'list' => ['label' => 'Compact list', 'template' => $templates.'list.php'],
        'table' => ['label' => 'Sortable table', 'template' => $templates.'table.php'],
    ]);
});

it('ships a template file for every built-in style', function (): void {
    foreach (Styles::all() as $slug => $style) {
        expect(is_readable($style['template']))->toBeTrue("{$slug} has no template");
    }
});

it('adds a style from the filter and drops malformed entries', function (): void {
    Filters\expectApplied('uamswp_degrees_programs_styles')->once()->andReturnUsing(static fn (array $styles): array => $styles + [
        'compact' => ['label' => 'Theme compact', 'template' => '/theme/compact.php'],
        'broken' => ['label' => 'No template'],
        7 => ['label' => 'Numeric slug', 'template' => '/x.php'],
    ]);

    expect(array_keys(Styles::all()))->toBe(['cards', 'list', 'table', 'compact']);
});

it('puts the cards style back when a filter removes it or returns nonsense', function (mixed $returned): void {
    Filters\expectApplied('uamswp_degrees_programs_styles')->andReturn($returned);

    expect(Styles::get('cards')['label'])->toBe('Cards with filters');
})->with([
    'empty array' => [[]],
    'not an array' => ['oops'],
]);

it('returns a style the filter added by its slug', function (): void {
    Filters\expectApplied('uamswp_degrees_programs_styles')->andReturnUsing(static fn (array $styles): array => $styles + [
        'compact' => ['label' => 'Theme compact', 'template' => '/theme/compact.php'],
    ]);

    expect(Styles::get('compact'))->toBe(['label' => 'Theme compact', 'template' => '/theme/compact.php']);
});

it('lets a filter replace a built-in style or keep only the cards', function (): void {
    Filters\expectApplied('uamswp_degrees_programs_styles')->andReturnUsing(static fn (array $styles): array => ['table' => ['label' => 'Theme table', 'template' => '/theme/table.php']]);

    expect(Styles::all())->toBe([
        'table' => ['label' => 'Theme table', 'template' => '/theme/table.php'],
        'cards' => ['label' => 'Cards with filters', 'template' => dirname(UAMSWP_DEGREES_PROGRAMS_FILE).'/templates/cards.php'],
    ]);
});

it('falls back to the cards style for an unknown or retired slug', function (string $slug): void {
    expect(Styles::get($slug)['label'])->toBe('Cards with filters');
})->with([
    'unknown' => ['gone'],
    'the retired grouped list' => ['grouped'],
    'the retired A to Z index' => ['az'],
]);
