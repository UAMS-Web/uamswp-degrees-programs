<?php

/**
 * UAMSWeb\FilteredList\Item: pure PHP, no WordPress.
 *
 * @see includes/Item.php
 */

declare(strict_types=1);

use UAMSWeb\FilteredList\Item;

/**
 * A program with every field set, or with the named fields overridden.
 *
 * @param  array<string, mixed>  $fields
 */
function item_test_item(array $fields = []): Item
{
    $fields += [
        'name' => 'Public Health',
        'credential' => 'MPH',
        'college' => 'Fay W. Boozman College of Public Health',
        'department' => 'Epidemiology',
        'values' => ['degreelevel' => ['Masters', 'Doctoral'], 'pace' => ['Part-time']],
        'options' => ['Online', 'Hybrid'],
        'description' => 'Not searched.',
        'url' => 'https://publichealth.uams.edu/',
        'keywords' => 'Biostatistics, MPH',
    ];

    return new Item(...$fields);
}

it('needs only a name', function (): void {
    $item = new Item('Nursing');

    expect([$item->subtitle, $item->group, $item->subgroup, $item->values, $item->options, $item->description, $item->url, $item->keywords])
        ->toBe(['', '', '', [], [], '', '', '']);
});

it('shows the credential in parentheses after the name', function (): void {
    expect(item_test_item()->display_name())->toBe('Public Health (MPH)');
});

it('shows the name alone when there is no credential', function (): void {
    expect(item_test_item(['credential' => ''])->display_name())->toBe('Public Health');
});

it('returns a column\'s values, or none for a column it has no value in', function (): void {
    $item = item_test_item();

    expect($item->values_for('degreelevel'))->toBe(['Masters', 'Doctoral'])
        ->and($item->values_for('length'))->toBe([]);
});

it('builds the search text from every searchable field, lowercased, in order', function (): void {
    expect(item_test_item()->search_text())
        ->toBe('public health (mph) fay w. boozman college of public health epidemiology biostatistics, mph masters doctoral part-time online hybrid');
});

it('leaves no doubled or edge spaces where fields are empty', function (): void {
    $item = item_test_item(['credential' => '', 'college' => '', 'department' => '', 'keywords' => '', 'values' => [], 'options' => []]);

    expect($item->search_text())->toBe('public health');
});

// cspell:ignore Boozman degreelevel
