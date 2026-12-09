<?php

/**
 * UAMSWeb\DegreesPrograms\ProgramParser: pure PHP, no WordPress.
 *
 * @see includes/ProgramParser.php
 */

declare(strict_types=1);

use UAMSWeb\DegreesPrograms\Program;
use UAMSWeb\DegreesPrograms\ProgramParser;

/**
 * The header row exactly as the Excel template has it.
 *
 * @return list<string>
 */
function uamswp_dp_template_header(): array
{
    return ['Program Name', 'Credential', 'Program Level', 'College', 'Department', 'On Campus', 'Online', 'Hybrid', 'Location', 'Description', 'Program Page URL', 'Search Keywords'];
}

it('reads every template column', function (): void {
    $result = ProgramParser::parse([
        uamswp_dp_template_header(),
        ['Public Health', 'MPH', 'Graduate, Certificate', 'Fay W. Boozman College of Public Health', 'Epidemiology', 'Yes', '', 'yes', 'Little Rock; Northwest', "First.\nSecond.", 'https://publichealth.uams.edu/', 'epidemiology'],
    ]);

    expect($result['missing'])->toBe([])
        ->and($result['programs'])->toHaveCount(1);

    $program = $result['programs'][0];

    expect($program->name)->toBe('Public Health')
        ->and($program->credential)->toBe('MPH')
        ->and($program->display_name())->toBe('Public Health (MPH)')
        ->and($program->levels)->toBe(['Graduate', 'Certificate'])
        ->and($program->college)->toBe('Fay W. Boozman College of Public Health')
        ->and($program->department)->toBe('Epidemiology')
        ->and($program->formats)->toBe(['on-campus', 'hybrid'])
        ->and($program->locations)->toBe(['Little Rock', 'Northwest'])
        ->and($program->description)->toBe("First.\nSecond.")
        ->and($program->url)->toBe('https://publichealth.uams.edu/')
        ->and($program->keywords)->toBe('epidemiology');
});

it('finds columns by header text, in any order, ignoring case, spacing and the HTML TablePress adds', function (): void {
    $result = ProgramParser::parse([
        ['<a href="#">program page url</a>', '<strong>PROGRAM NAME</strong>', 'online', '<span style="color:#FFFFFF;">College</span>'],
        ['https://nursing.uams.edu/', 'Nursing', 'X', 'College of Nursing'],
    ]);

    $program = $result['programs'][0];

    expect($program->name)->toBe('Nursing')
        ->and($program->url)->toBe('https://nursing.uams.edu/')
        ->and($program->formats)->toBe(['online'])
        ->and($program->college)->toBe('College of Nursing');
});

it('takes the address from a hyperlink TablePress made out of an Excel link', function (): void {
    $result = ProgramParser::parse([
        ['Program Name', 'Program Page URL'],
        ['Pharmacy', '<a href="https://pharmacy.uams.edu/pharmd/" title="tip">Pharmacy page</a>'],
    ]);

    expect($result['programs'][0]->url)->toBe('https://pharmacy.uams.edu/pharmd/');
});

it('keeps only http, https and site-relative addresses', function (string $cell, string $expected): void {
    $result = ProgramParser::parse([['Program Name', 'URL'], ['A', $cell]]);

    expect($result['programs'][0]->url)->toBe($expected);
})->with([
    'https' => ['https://uams.edu/', 'https://uams.edu/'],
    'http' => ['http://uams.edu/', 'http://uams.edu/'],
    'site-relative' => ['/academics/nursing/', '/academics/nursing/'],
    'javascript' => ['javascript:alert(1)', ''],
    'protocol-relative' => ['//evil.example/', ''],
    'bare words' => ['see the website', ''],
]);

it('skips rows TablePress hides and rows with no program name', function (): void {
    $result = ProgramParser::parse(
        [['Program Name'], ['Shown'], ['Hidden'], [''], ['   ']],
        [1, 1, 0, 1, 1]
    );

    expect(array_map(static fn (Program $program): string => $program->name, $result['programs']))->toBe(['Shown']);
});

it('reads the header row even when it is hidden in TablePress', function (): void {
    $result = ProgramParser::parse([['Program Name'], ['Nursing']], [0, 1]);

    expect($result['programs'])->toHaveCount(1);
});

it('sorts programs by name, naturally and without regard to case', function (): void {
    $result = ProgramParser::parse([['Program Name'], ['nursing'], ['Medicine'], ['Physician Assistant Studies'], ['Biostatistics']]);

    expect(array_map(static fn (Program $program): string => $program->name, $result['programs']))
        ->toBe(['Biostatistics', 'Medicine', 'nursing', 'Physician Assistant Studies']);
});

it('reports a missing program name column', function (array $data): void {
    expect(ProgramParser::parse($data))->toBe(['programs' => [], 'missing' => ['name']]);
})->with([
    'empty table' => [[]],
    'no name column' => [[['College', 'Credential'], ['College of Nursing', 'BSN']]],
]);

it('treats only yes-like values as a format', function (): void {
    $result = ProgramParser::parse([
        ['Program Name', 'On Campus', 'Online', 'Hybrid'],
        ['A', 'No', 'n/a', ''],
        ['B', 'YES', 'y', '1'],
    ]);

    expect($result['programs'][0]->formats)->toBe([])
        ->and($result['programs'][1]->formats)->toBe(['on-campus', 'online', 'hybrid']);
});

it('decodes entities and strips markup from plain fields but keeps the description as written', function (): void {
    $result = ProgramParser::parse([
        ['Program Name', 'College', 'Description'],
        ['<strong>Health &amp; Science</strong>', 'College of Health Professions', 'Text with <em>emphasis</em>.'],
    ]);

    $program = $result['programs'][0];

    expect($program->name)->toBe('Health & Science')
        ->and($program->description)->toBe('Text with <em>emphasis</em>.');
});

it('builds the search text from every searchable field, lowercased', function (): void {
    $result = ProgramParser::parse([
        uamswp_dp_template_header(),
        ['Nursing', 'BSN', 'Undergraduate', 'College of Nursing', '', 'Yes', '', '', 'Little Rock', 'Not searched.', '', 'RN, registered nurse'],
    ]);

    expect($result['programs'][0]->search_text())
        ->toBe('nursing (bsn) college of nursing rn, registered nurse undergraduate little rock');
});

it('ignores cells that are not text or numbers', function (): void {
    $result = ProgramParser::parse([['Program Name', 'Credential'], ['Nursing', ['not', 'a', 'string']]]);

    expect($result['programs'][0]->credential)->toBe('');
});

it('normalizes header text', function (): void {
    expect(ProgramParser::normalize_header(' <b>Program&nbsp;Page URL</b> '))->toBe('programpageurl');
});

// Boozman: Fay W. Boozman College of Public Health. programpageurl: a normalized header.
// cspell:ignore Boozman programpageurl
