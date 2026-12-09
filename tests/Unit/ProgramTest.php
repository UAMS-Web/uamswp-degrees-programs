<?php

/**
 * UAMSWeb\DegreesPrograms\Program: pure PHP, no WordPress.
 *
 * @see includes/Program.php
 */

declare(strict_types=1);

use UAMSWeb\DegreesPrograms\Program;

/**
 * A program with every field set, or with the named fields overridden.
 *
 * @param  array<string, mixed>  $fields
 */
function program_test_program(array $fields = []): Program
{
    $fields += [
        'name' => 'Public Health',
        'credential' => 'MPH',
        'levels' => ['Graduate', 'Certificate'],
        'college' => 'Fay W. Boozman College of Public Health',
        'department' => 'Epidemiology',
        'formats' => ['online'],
        'locations' => ['Little Rock', 'Northwest'],
        'description' => 'Not searched.',
        'url' => 'https://publichealth.uams.edu/',
        'keywords' => 'Biostatistics, MPH',
    ];

    return new Program(...$fields);
}

it('lists the three delivery formats in the template column order', function (): void {
    expect(Program::formats())->toBe([
        'on-campus' => 'On Campus',
        'online' => 'Online',
        'hybrid' => 'Hybrid',
    ]);
});

it('shows the credential in parentheses after the name', function (): void {
    expect(program_test_program()->display_name())->toBe('Public Health (MPH)');
});

it('shows the name alone when there is no credential', function (): void {
    expect(program_test_program(['credential' => ''])->display_name())->toBe('Public Health');
});

it('builds the search text from every searchable field, lowercased, in order', function (): void {
    expect(program_test_program()->search_text())
        ->toBe('public health (mph) fay w. boozman college of public health epidemiology biostatistics, mph graduate certificate little rock northwest');
});

it('leaves no doubled or edge spaces where fields are empty', function (): void {
    $program = program_test_program(['credential' => '', 'college' => '', 'department' => '', 'keywords' => '', 'levels' => [], 'locations' => []]);

    expect($program->search_text())->toBe('public health');
});

// cspell:ignore Boozman
