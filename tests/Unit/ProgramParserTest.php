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

/**
 * How to read one field back from a parsed program, and a cell value that sets it.
 *
 * @return array{0: Closure(Program): mixed, 1: string, 2: mixed}
 */
function program_parser_test_field(string $field): array
{
    return match ($field) {
        'credential' => [static fn (Program $p): string => $p->credential, 'BSN', 'BSN'],
        'levels' => [static fn (Program $p): array => $p->levels, 'Graduate, Certificate', ['Graduate', 'Certificate']],
        'college' => [static fn (Program $p): string => $p->college, 'College of Nursing', 'College of Nursing'],
        'department' => [static fn (Program $p): string => $p->department, 'Nursing Science', 'Nursing Science'],
        'on-campus', 'online', 'hybrid' => [static fn (Program $p): array => $p->formats, 'Yes', [$field]],
        'locations' => [static fn (Program $p): array => $p->locations, 'Little Rock; Texarkana', ['Little Rock', 'Texarkana']],
        'description' => [static fn (Program $p): string => $p->description, 'About it.', 'About it.'],
        'url' => [static fn (Program $p): string => $p->url, 'https://nursing.uams.edu/', 'https://nursing.uams.edu/'],
        'keywords' => [static fn (Program $p): string => $p->keywords, 'RN', 'RN'],
        default => throw new InvalidArgumentException($field),
    };
}

it('reads a column under every accepted header spelling', function (string $header, string $field): void {
    if ($field === 'name') {
        $result = ProgramParser::parse([[$header], ['Nursing']]);

        expect($result['programs'][0]->name)->toBe('Nursing');

        return;
    }

    [$read, $cell, $expected] = program_parser_test_field($field);
    $result = ProgramParser::parse([['Program Name', $header], ['Nursing', $cell]]);

    expect($read($result['programs'][0]))->toBe($expected);
})->with([
    ['Program Name', 'name'], ['Program', 'name'], ['Name', 'name'],
    ['Credential', 'credential'], ['Degree', 'credential'], ['Degree Type', 'credential'], ['Abbreviation', 'credential'],
    ['Program Level', 'levels'], ['Level', 'levels'], ['Levels', 'levels'], ['Program Type', 'levels'], ['Type', 'levels'],
    ['College', 'college'], ['School', 'college'],
    ['Department', 'department'], ['Dept', 'department'],
    ['On Campus', 'on-campus'], ['Online', 'online'], ['Hybrid', 'hybrid'],
    ['Location', 'locations'], ['Locations', 'locations'], ['Campus Location', 'locations'],
    ['Description', 'description'], ['Summary', 'description'],
    ['Program Page URL', 'url'], ['Program Page', 'url'], ['Program URL', 'url'], ['URL', 'url'], ['Link', 'url'],
    ['Search Keywords', 'keywords'], ['Keywords', 'keywords'], ['Tags', 'keywords'],
]);

it('accepts every yes-like value in a format column, in any case', function (string $value): void {
    $result = ProgramParser::parse([['Program Name', 'On Campus'], ['Nursing', $value]]);

    expect($result['programs'][0]->formats)->toBe(['on-campus']);
})->with(['yes', 'Y', 'x', 'TRUE', '1']);

it('lists the yes-like values', function (): void {
    expect(ProgramParser::yes_values())->toBe(['yes', 'y', 'x', 'true', '1']);
});

it('reads tables whose rows and cells are not keyed from zero', function (): void {
    $result = ProgramParser::parse(
        [5 => [3 => 'Program Name', 4 => 'Credential'], 6 => [3 => 'Nursing', 4 => 'BSN'], 7 => [3 => 'Hidden', 4 => 'X']],
        [10 => 1, 11 => 1, 12 => 0]
    );

    expect(array_map(static fn (Program $program): string => $program->display_name(), $result['programs']))->toBe(['Nursing (BSN)']);
});

it('reads row visibility given as strings', function (): void {
    $result = ProgramParser::parse([['Program Name'], ['Shown'], ['Hidden']], ['1', '1', '0']);

    expect(array_map(static fn (Program $program): string => $program->name, $result['programs']))->toBe(['Shown']);
});

it('reads a missing column and a short row as empty', function (): void {
    $result = ProgramParser::parse([['Program Name', 'Credential'], ['Nursing']]);
    $program = $result['programs'][0];

    expect($program->credential)->toBe('')
        ->and($program->college)->toBe('')
        ->and($program->levels)->toBe([])
        ->and($program->formats)->toBe([])
        ->and($program->url)->toBe('');
});

it('keeps reading after a row with no program name', function (): void {
    $result = ProgramParser::parse([['Program Name'], ['First'], [''], ['Second']]);

    expect(array_map(static fn (Program $program): string => $program->name, $result['programs']))->toBe(['First', 'Second']);
});

it('uses the first of two columns with the same header', function (): void {
    $result = ProgramParser::parse([['Program Name', 'Name'], ['First', 'Second']]);

    expect($result['programs'][0]->name)->toBe('First');
});

it('trims the description', function (): void {
    $result = ProgramParser::parse([['Program Name', 'Description'], ['Nursing', "  About it.\n "]]);

    expect($result['programs'][0]->description)->toBe('About it.');
});

it('decodes quote entities in plain fields', function (): void {
    $result = ProgramParser::parse([['Program Name'], ['&quot;Quoted&quot; &#039;single&#039; &apos;html5&apos;']]);

    expect($result['programs'][0]->name)->toBe('"Quoted" \'single\' \'html5\'');
});

it('drops empty and repeated items from a list cell', function (): void {
    $result = ProgramParser::parse([['Program Name', 'Program Level'], ['Nursing', 'Graduate,, Certificate; Graduate']]);

    expect($result['programs'][0]->levels)->toBe(['Graduate', 'Certificate']);
});

it('reads a numeric cell as text', function (): void {
    $result = ProgramParser::parse([['Program Name', 'Credential'], ['Nursing', 2024]]);

    expect($result['programs'][0]->credential)->toBe('2024');
});

// Boozman: Fay W. Boozman College of Public Health. programpageurl: a normalized header.
// cspell:ignore Boozman programpageurl
