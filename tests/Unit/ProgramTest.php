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
        'college' => 'Fay W. Boozman College of Public Health',
        'department' => 'Epidemiology',
        'values' => ['degreelevel' => ['Masters', 'Doctoral'], 'pace' => ['Part-time']],
        'options' => ['Online', 'Hybrid'],
        'description' => 'Not searched.',
        'url' => 'https://publichealth.uams.edu/',
        'keywords' => 'Biostatistics, MPH',
    ];

    return new Program(...$fields);
}

it('needs only a name', function (): void {
    $program = new Program('Nursing');

    expect([$program->credential, $program->college, $program->department, $program->values, $program->options, $program->description, $program->url, $program->keywords])
        ->toBe(['', '', '', [], [], '', '', '']);
});

it('shows the credential in parentheses after the name', function (): void {
    expect(program_test_program()->display_name())->toBe('Public Health (MPH)');
});

it('shows the name alone when there is no credential', function (): void {
    expect(program_test_program(['credential' => ''])->display_name())->toBe('Public Health');
});

it('returns a column\'s values, or none for a column it has no value in', function (): void {
    $program = program_test_program();

    expect($program->values_for('degreelevel'))->toBe(['Masters', 'Doctoral'])
        ->and($program->values_for('length'))->toBe([]);
});

it('builds the search text from every searchable field, lowercased, in order', function (): void {
    expect(program_test_program()->search_text())
        ->toBe('public health (mph) fay w. boozman college of public health epidemiology biostatistics, mph masters doctoral part-time online hybrid');
});

it('leaves no doubled or edge spaces where fields are empty', function (): void {
    $program = program_test_program(['credential' => '', 'college' => '', 'department' => '', 'keywords' => '', 'values' => [], 'options' => []]);

    expect($program->search_text())->toBe('public health');
});

// cspell:ignore Boozman degreelevel
