<?php

/**
 * UAMSWeb\DegreesPrograms\Block, with WordPress mocked and TablePress replaced by its double.
 *
 * Rendering uses a fixture style template that prints the view it receives, so these
 * tests check what Block::render() hands a template. The cards template's own markup
 * is checked end to end against a WordPress site.
 *
 * @see includes/Block.php
 * @see tests/Unit/fixtures/dump-view.php
 */

declare(strict_types=1);

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use UAMSWeb\DegreesPrograms\Block;
use UAMSWeb\DegreesPrograms\Column;
use UAMSWeb\DegreesPrograms\Program;

require_once __DIR__.'/Doubles/tablepress-helpers.php';

/**
 * A program with only the fields the filter tests read.
 *
 * @param  array<string, list<string>>  $values
 * @param  list<string>  $options
 */
function uamswp_dp_program(string $name, array $values = [], string $college = '', array $options = []): Program
{
    return new Program(name: $name, college: $college, values: $values, options: $options);
}

/**
 * Columns for the filter tests: a college, two filters, a fact, three yes/no options and a hidden column.
 *
 * @return list<Column>
 */
function uamswp_dp_columns(): array
{
    return [
        new Column('programname', 'Program Name', 0, 'name'),
        new Column('level', 'Degree level', 1, 'filter'),
        new Column('oncampus', 'On Campus', 2, 'option'),
        new Column('length', 'Length', 3, 'fact'),
        new Column('school', 'School', 4, 'college'),
        new Column('online', 'Online', 5, 'option'),
        new Column('pace', 'Pace', 6, 'filter'),
        new Column('hybrid', 'Hybrid', 7, 'option'),
        new Column('notes', 'Notes', 8, 'hidden'),
    ];
}

/**
 * Route the cards style, and an "other" style, to the fixture templates.
 */
function uamswp_dp_fixture_styles(): void
{
    $fixtures = __DIR__.'/fixtures';

    Filters\expectApplied('uamswp_degrees_programs_styles')->andReturn([
        'cards' => ['label' => 'Cards', 'template' => $fixtures.'/dump-view.php'],
        'other' => ['label' => 'Other', 'template' => $fixtures.'/dump-view-other.php'],
        'missing' => ['label' => 'Missing', 'template' => $fixtures.'/no-such-template.php'],
    ]);
}

/**
 * Render the block and decode what the fixture template printed.
 *
 * @param  array<string, mixed>  $attributes
 * @return array{template: string, view: array<string, mixed>}
 */
function uamswp_dp_render_view(array $attributes): array
{
    $decoded = json_decode(Block::render($attributes), true);

    expect($decoded)->toBeArray();

    /** @var array{template: string, view: array<string, mixed>} $decoded */
    return $decoded;
}

/**
 * The notice markup an editor sees.
 */
function uamswp_dp_notice(string $message): string
{
    return '<div class="uamswp-dp-notice" role="note"><p>'.$message.'</p></div>';
}

beforeEach(function (): void {
    uamswp_dp_tablepress_install([
        '7' => [
            'name' => 'Programs',
            'data' => [
                ['Program Name', 'Credential', 'Program Level', 'College', 'Online'],
                ['Pharmacy', 'PharmD', 'Professional', 'College of Pharmacy', ''],
                ['Nursing', 'BSN', 'Undergraduate', 'College of Nursing', 'Yes'],
            ],
            'visibility' => ['rows' => [1, 1, 1]],
        ],
        '8' => ['name' => 'No name column', 'data' => [['College'], ['College of Nursing']]],
    ]);

    Functions\when('is_wp_error')->alias(static fn (mixed $value): bool => $value instanceof WP_Error);
    Functions\when('__')->returnArg();
    Functions\when('esc_html')->returnArg();
    Functions\when('sanitize_text_field')->returnArg();
    Functions\when('current_user_can')->justReturn(true);
    Functions\when('wp_unique_id')->alias(static fn (string $prefix): string => $prefix.'1');
    Functions\when('sanitize_html_class')->alias(static fn (string $value): string => (string) preg_replace('/[^A-Za-z0-9_-]/', '', $value));
    Functions\when('get_block_wrapper_attributes')->alias(static function (array $extra): string {
        $extra['class'] = 'wp-block '.$extra['class'];

        return implode(' ', array_map(static fn (string $name, string $value): string => $name.'="'.$value.'"', array_keys($extra), $extra));
    });
});

afterEach(function (): void {
    uamswp_dp_tablepress_remove();
});

it('orders filter choices by the set order, then any others alphabetically without regard to case', function (): void {
    $groups = Block::groups([
        uamswp_dp_program('A', ['level' => ['Residency', 'Certificate']]),
        uamswp_dp_program('B', ['level' => ['Professional', 'Graduate', 'apprenticeship']]),
        uamswp_dp_program('C', ['level' => ['Fellowship', 'Undergraduate', 'Graduate']]),
    ], [new Column('level', 'Level', 0, 'filter')], 'Format');

    expect(Block::choice_order())->toBe(['Undergraduate', 'Graduate', 'Professional', 'Certificate'])
        ->and($groups[0]['choices'])->toBe(['Undergraduate', 'Graduate', 'Professional', 'Certificate', 'apprenticeship', 'Fellowship', 'Residency']);
});

it('builds the college dropdown first, then the filters and options in column order', function (): void {
    $groups = Block::groups([
        uamswp_dp_program('A', ['level' => ['Masters'], 'pace' => ['Full-time']], 'College B', ['Online', 'Hybrid']),
        uamswp_dp_program('B', ['level' => ['Doctoral'], 'pace' => ['Part-time'], 'length' => ['2 years']], 'College A', ['On Campus']),
    ], uamswp_dp_columns(), 'Delivery');

    expect($groups)->toBe([
        ['id' => 'college', 'label' => 'School', 'control' => 'select', 'source' => 'college', 'key' => '', 'choices' => ['College A', 'College B']],
        ['id' => 'f-level', 'label' => 'Degree level', 'control' => 'checkbox', 'source' => 'values', 'key' => 'level', 'choices' => ['Doctoral', 'Masters']],
        ['id' => 'options', 'label' => 'Delivery', 'control' => 'checkbox', 'source' => 'options', 'key' => '', 'choices' => ['On Campus', 'Online', 'Hybrid']],
        ['id' => 'f-pace', 'label' => 'Pace', 'control' => 'checkbox', 'source' => 'values', 'key' => 'pace', 'choices' => ['Full-time', 'Part-time']],
    ]);
});

it('offers only the options some program has, in column order', function (): void {
    $groups = Block::groups([
        uamswp_dp_program('A', [], '', ['Hybrid']),
        uamswp_dp_program('B', [], '', ['Hybrid', 'On Campus']),
    ], uamswp_dp_columns(), 'Format');

    expect($groups)->toHaveCount(1)
        ->and($groups[0]['choices'])->toBe(['On Campus', 'Hybrid']);
});

it('leaves out a group with fewer than two choices', function (): void {
    $groups = Block::groups([
        uamswp_dp_program('A', ['level' => ['Masters']], 'College A', ['Online']),
        uamswp_dp_program('B', ['level' => ['Masters']], 'College A', ['Online']),
    ], uamswp_dp_columns(), 'Format');

    expect($groups)->toBe([]);
});

it('makes a filter with many choices a dropdown', function (int $count, string $control): void {
    $programs = array_map(static fn (int $n): Program => uamswp_dp_program('P'.$n, ['level' => ['Level '.$n]]), range(1, $count));

    expect(Block::groups($programs, [new Column('level', 'Level', 0, 'filter')], 'Format')[0]['control'])->toBe($control);
})->with([
    'at the limit' => [8, 'checkbox'],
    'over the limit' => [9, 'select'],
]);

it('sets the checkbox limit', function (): void {
    expect(Block::max_checkboxes())->toBe(8);
});

it('lists colleges once each, naturally and without regard to case, and leaves out blanks', function (): void {
    $colleges = Block::colleges([
        uamswp_dp_program('A', [], 'b College'),
        uamswp_dp_program('B', [], ''),
        uamswp_dp_program('C', [], 'College 10'),
        uamswp_dp_program('D', [], 'College 9'),
        uamswp_dp_program('E', [], 'b College'),
        uamswp_dp_program('F', [], 'a College'),
    ]);

    expect($colleges)->toBe(['a College', 'b College', 'College 9', 'College 10']);
});

it('gives a card the values it has in each group', function (): void {
    $program = uamswp_dp_program('A', ['level' => ['Masters', 'Doctoral']], 'College A', ['Online']);
    $blank = uamswp_dp_program('B');

    expect(Block::program_choices($program, ['source' => 'college', 'key' => '']))->toBe(['College A'])
        ->and(Block::program_choices($blank, ['source' => 'college', 'key' => '']))->toBe([])
        ->and(Block::program_choices($program, ['source' => 'options', 'key' => '']))->toBe(['Online'])
        ->and(Block::program_choices($program, ['source' => 'values', 'key' => 'level']))->toBe(['Masters', 'Doctoral'])
        ->and(Block::program_choices($program, ['source' => 'values', 'key' => 'pace']))->toBe([]);
});

it('lists a card\'s facts in column order, with its options as one fact', function (): void {
    $program = uamswp_dp_program('A', ['level' => ['Masters'], 'length' => ['2 years'], 'pace' => ['Full-time', 'Part-time'], 'notes' => ['hidden']], 'College A', ['Online', 'Hybrid']);

    expect(Block::facts($program, uamswp_dp_columns(), 'Delivery'))->toBe([
        ['label' => 'Degree level', 'values' => ['Masters']],
        ['label' => 'Delivery', 'values' => ['Online', 'Hybrid']],
        ['label' => 'Length', 'values' => ['2 years']],
        ['label' => 'Pace', 'values' => ['Full-time', 'Part-time']],
    ]);
});

it('leaves out facts a card has no value for', function (): void {
    expect(Block::facts(uamswp_dp_program('A', ['pace' => ['Full-time']]), uamswp_dp_columns(), 'Format'))
        ->toBe([['label' => 'Pace', 'values' => ['Full-time']]]);
});

it('reads a program\'s values in a column of any role', function (string $role, array $expected): void {
    $program = new Program(name: 'Nursing', credential: 'BSN', college: 'College of Nursing', department: 'Nursing Science', values: ['pace' => ['Full-time', 'Part-time']], options: ['Online'], description: 'About it.', url: '/n/', keywords: 'rn');
    $label = $role === 'option' ? 'Online' : 'Pace';

    expect(Block::column_values($program, new Column('pace', $label, 0, $role)))->toBe($expected);
})->with([
    'college' => ['college', ['College of Nursing']],
    'credential' => ['credential', ['BSN']],
    'department' => ['department', ['Nursing Science']],
    'filter' => ['filter', ['Full-time', 'Part-time']],
    'fact' => ['fact', ['Full-time', 'Part-time']],
    'option the program has' => ['option', ['Online']],
    'name' => ['name', []],
    'description' => ['description', []],
    'url' => ['url', []],
    'keywords' => ['keywords', []],
    'hidden' => ['hidden', []],
]);

it('reads no value from a yes/no column the program has no yes in, or an empty single field', function (): void {
    $program = new Program(name: 'Nursing', options: ['Hybrid']);

    expect(Block::column_values($program, new Column('online', 'Online', 0, 'option')))->toBe([])
        ->and(Block::column_values($program, new Column('college', 'College', 0, 'college')))->toBe([]);
});

/**
 * Section labels and the program names in each, for comparing.
 *
 * @param  list<array{id: string, label: string, programs: list<Program>}>  $sections
 * @return array<string, list<string>>
 */
function uamswp_dp_section_names(array $sections): array
{
    $names = [];

    foreach ($sections as $section) {
        $names[$section['id'].' '.$section['label']] = array_map(static fn (Program $program): string => $program->name, $section['programs']);
    }

    return $names;
}

it('groups programs by college by default, in order, with programs that have none last', function (): void {
    $programs = [
        uamswp_dp_program('A', [], 'College of Pharmacy'),
        uamswp_dp_program('B', [], ''),
        uamswp_dp_program('C', [], 'College of Medicine'),
        uamswp_dp_program('D', [], 'College of Pharmacy'),
    ];

    expect(uamswp_dp_section_names(Block::sections($programs, uamswp_dp_columns(), '')))->toBe([
        'section-1 College of Medicine' => ['C'],
        'section-2 College of Pharmacy' => ['A', 'D'],
        'section-3 Other' => ['B'],
    ]);
});

it('groups by the chosen column, under each program\'s first value, in choice order', function (): void {
    $programs = [
        uamswp_dp_program('A', ['level' => ['Graduate', 'Certificate']], 'College A'),
        uamswp_dp_program('B', ['level' => ['Undergraduate']], 'College A'),
        uamswp_dp_program('C', ['level' => ['Certificate']], 'College B'),
    ];

    expect(uamswp_dp_section_names(Block::sections($programs, uamswp_dp_columns(), 'level')))->toBe([
        'section-1 Undergraduate' => ['B'],
        'section-2 Graduate' => ['A'],
        'section-3 Certificate' => ['C'],
    ]);
});

it('groups by the chosen column even when it comes after the college column', function (): void {
    $columns = [new Column('school', 'School', 0, 'college'), new Column('pace', 'Pace', 1, 'filter')];
    $programs = [uamswp_dp_program('A', ['pace' => ['Part-time']], 'College A'), uamswp_dp_program('B', ['pace' => ['Full-time']], 'College A')];

    expect(uamswp_dp_section_names(Block::sections($programs, $columns, 'pace')))->toBe([
        'section-1 Full-time' => ['B'],
        'section-2 Part-time' => ['A'],
    ]);
});

it('falls back to the college column when the chosen column does not exist', function (): void {
    $programs = [uamswp_dp_program('A', [], 'College B'), uamswp_dp_program('B', [], 'College A')];

    expect(array_keys(uamswp_dp_section_names(Block::sections($programs, uamswp_dp_columns(), 'gone'))))->toBe(['section-1 College A', 'section-2 College B']);
});

it('puts every program in one unnamed section when there is nothing to group by', function (): void {
    $programs = [uamswp_dp_program('A'), uamswp_dp_program('B')];

    expect(uamswp_dp_section_names(Block::sections($programs, [new Column('programname', 'Program Name', 0, 'name')], '')))->toBe(['section-1 ' => ['A', 'B']]);
});

it('groups by number-like values, kept as text, in numeric order', function (): void {
    $programs = [uamswp_dp_program('A', ['level' => ['10']]), uamswp_dp_program('B', ['level' => ['2']])];
    $sections = Block::sections($programs, uamswp_dp_columns(), 'level');

    expect(array_keys(uamswp_dp_section_names($sections)))->toBe(['section-1 2', 'section-2 10'])
        ->and($sections[0]['label'])->toBe('2');
});

it('sections programs by the first letter of their name, with other first characters under # first', function (): void {
    $programs = array_map(static fn (string $name): Program => uamswp_dp_program($name), ['3D Imaging', 'anatomy', 'Biology', 'Bioethics', 'Éclat', '(Pre) Med', 'Zoology']);

    expect(uamswp_dp_section_names(Block::letters($programs)))->toBe([
        'letter-1 #' => ['3D Imaging', '(Pre) Med'],
        'letter-2 A' => ['anatomy'],
        'letter-3 B' => ['Biology', 'Bioethics'],
        'letter-4 Z' => ['Zoology'],
        'letter-5 É' => ['Éclat'],
    ]);
});

it('returns no letters for no programs', function (): void {
    expect(Block::letters([]))->toBe([]);
});

it('lists the table columns after Program in column order, with the options as one', function (): void {
    $columns = [...uamswp_dp_columns(), new Column('dept', 'Department', 9, 'department'), new Column('cred', 'Credential', 10, 'credential')];

    expect(Block::table_headers($columns, 'Delivery'))->toBe([
        ['key' => 'level', 'label' => 'Degree level'],
        ['key' => 'options', 'label' => 'Delivery'],
        ['key' => 'length', 'label' => 'Length'],
        ['key' => 'college', 'label' => 'School'],
        ['key' => 'pace', 'label' => 'Pace'],
        ['key' => 'department', 'label' => 'Department'],
    ]);
});

it('fills a table cell from the program', function (string $key, string $expected): void {
    $program = new Program(name: 'Nursing', college: 'College of Nursing', department: 'Nursing Science', values: ['pace' => ['Full-time', 'Part-time']], options: ['Online', 'Hybrid']);

    expect(Block::table_cell($program, $key))->toBe($expected);
})->with([
    'college' => ['college', 'College of Nursing'],
    'department' => ['department', 'Nursing Science'],
    'options' => ['options', 'Online, Hybrid'],
    'a value column' => ['pace', 'Full-time, Part-time'],
    'a column the program has no value in' => ['length', ''],
]);

it('summarizes a program for the compact rows', function (): void {
    $program = uamswp_dp_program('A', ['level' => ['Masters'], 'pace' => ['Full-time', 'Part-time']], 'College A', ['Online']);

    expect(Block::summary($program, uamswp_dp_columns(), 'Format'))->toBe('College A | Masters | Online | Full-time, Part-time')
        ->and(Block::summary(uamswp_dp_program('B', ['pace' => ['Full-time']]), uamswp_dp_columns(), 'Format'))->toBe('Full-time')
        ->and(Block::summary(uamswp_dp_program('C', [], 'College C'), uamswp_dp_columns(), 'Format'))->toBe('College C')
        ->and(Block::summary(uamswp_dp_program('D'), uamswp_dp_columns(), 'Format'))->toBe('');
});

it('writes the attributes the script filters by, escaped', function (): void {
    Functions\when('esc_attr')->alias(static fn (string $text): string => htmlspecialchars($text, ENT_QUOTES));
    Functions\when('sanitize_title')->alias(static fn (string $text): string => trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($text)), '-'));
    $program = uamswp_dp_program('A "quoted"', ['level' => ['Masters', 'Dual degree']], 'College A', ['Online']);
    $groups = [['source' => 'college', 'key' => ''], ['source' => 'values', 'key' => 'level'], ['source' => 'options', 'key' => '']];

    expect(Block::item_attributes($program, $groups))
        ->toBe('data-dp-card data-search="a &quot;quoted&quot; college a masters dual degree online" data-dp-g-0="college-a" data-dp-g-1="masters dual-degree" data-dp-g-2="online"')
        ->and(Block::item_attributes($program, []))->toBe('data-dp-card data-search="a &quot;quoted&quot; college a masters dual degree online"');
});

it('names each column role for the editor', function (): void {
    expect(Block::role_labels())->toBe([
        ['value' => 'name', 'label' => 'Program name'],
        ['value' => 'credential', 'label' => 'Credential, after the name'],
        ['value' => 'college', 'label' => 'College (dropdown filter)'],
        ['value' => 'department', 'label' => 'Department, after the college'],
        ['value' => 'filter', 'label' => 'Filter, and show on the card'],
        ['value' => 'fact', 'label' => 'Show on the card only'],
        ['value' => 'option', 'label' => 'Yes/no option in the shared group'],
        ['value' => 'description', 'label' => 'Description'],
        ['value' => 'url', 'label' => 'Program page link'],
        ['value' => 'keywords', 'label' => 'Search keywords, not shown'],
        ['value' => 'hidden', 'label' => 'Do not use'],
    ]);
});

it('cycles the seven accent colors through the colleges', function (): void {
    $accents = Block::accents(array_map(static fn (int $n): string => 'College '.$n, range(1, 9)));

    expect($accents)->toBe([
        'College 1' => 1, 'College 2' => 2, 'College 3' => 3, 'College 4' => 4, 'College 5' => 5,
        'College 6' => 6, 'College 7' => 7, 'College 8' => 1, 'College 9' => 2,
    ]);
});

it('registers the block from its folder with the render callback', function (): void {
    Functions\expect('register_block_type')
        ->once()
        ->with(dirname(UAMSWP_DEGREES_PROGRAMS_FILE).'/blocks/degrees-programs', ['render_callback' => [Block::class, 'render']]);
    Functions\when('wp_styles')->justReturn((object) ['registered' => []]);

    Block::register();
});

it('versions the block stylesheets by their file times', function (): void {
    $folder = dirname(UAMSWP_DEGREES_PROGRAMS_FILE).'/blocks/degrees-programs';
    $saved = ['style.css' => filemtime($folder.'/style.css'), 'editor.css' => filemtime($folder.'/editor.css')];
    touch($folder.'/style.css', 1_000_000_000);
    touch($folder.'/editor.css', 1_000_000_100);

    $styles = (object) ['registered' => [
        'uamswp-degrees-programs-style' => (object) ['ver' => false],
        'uamswp-degrees-programs-editor-style' => (object) ['ver' => false],
    ]];
    Functions\when('register_block_type')->justReturn(false);
    Functions\when('wp_styles')->justReturn($styles);

    try {
        Block::register();
        clearstatcache();
        // Read the times back the way the code under test does: the test runner's file wrapper can report them a second off.
        $expected = ['style' => (string) filemtime($folder.'/style.css'), 'editor' => (string) filemtime($folder.'/editor.css')];
    } finally {
        foreach ($saved as $file => $time) {
            touch($folder.'/'.$file, (int) $time);
        }
    }

    expect($expected['style'])->not->toBe($expected['editor'])
        ->and($expected['style'])->not->toBe((string) filemtime($folder))
        ->and($styles->registered['uamswp-degrees-programs-style']->ver)->toBe($expected['style'])
        ->and($styles->registered['uamswp-degrees-programs-editor-style']->ver)->toBe($expected['editor']);
});

it('skips a block stylesheet WordPress has not registered', function (): void {
    $styles = (object) ['registered' => ['uamswp-degrees-programs-editor-style' => (object) ['ver' => false]]];
    Functions\when('register_block_type')->justReturn(false);
    Functions\when('wp_styles')->justReturn($styles);

    Block::register();

    expect(array_keys($styles->registered))->toBe(['uamswp-degrees-programs-editor-style'])
        ->and($styles->registered['uamswp-degrees-programs-editor-style']->ver)->toBeString();
});

it('hands the editor script the tables, styles and import link', function (): void {
    uamswp_dp_fixture_styles();
    Functions\when('admin_url')->alias(static fn (string $path): string => 'https://example.test/wp-admin/'.$path);
    Functions\when('wp_json_encode')->alias(static fn (mixed $data): string|false => json_encode($data));

    $expected = [
        'tablepressActive' => true,
        'tables' => [['id' => '7', 'name' => 'Programs'], ['id' => '8', 'name' => 'No name column']],
        'styles' => [
            ['value' => 'cards', 'label' => 'Cards'],
            ['value' => 'other', 'label' => 'Other'],
            ['value' => 'missing', 'label' => 'Missing'],
        ],
        'importUrl' => 'https://example.test/wp-admin/admin.php?page=tablepress_import',
        'roles' => Block::role_labels(),
        'backgrounds' => [
            ['value' => 'bg-auto', 'label' => 'Auto'],
            ['value' => 'bg-white', 'label' => 'White'],
            ['value' => 'bg-gray', 'label' => 'Gray'],
            ['value' => 'bg-red', 'label' => 'Red'],
            ['value' => 'bg-black', 'label' => 'Black'],
            ['value' => 'bg-blue', 'label' => 'Blue'],
            ['value' => 'bg-green', 'label' => 'Green'],
            ['value' => 'bg-teal', 'label' => 'Teal'],
            ['value' => 'bg-eggplant', 'label' => 'Eggplant'],
            ['value' => 'bg-orange', 'label' => 'Orange'],
        ],
        'panelStyles' => [
            ['value' => 'band', 'label' => 'Band color'],
            ['value' => 'shade', 'label' => 'Darker shade'],
            ['value' => 'white', 'label' => 'White panel'],
        ],
    ];

    Functions\expect('wp_add_inline_script')
        ->once()
        ->with(Block::EDITOR_HANDLE, 'window.uamswpDegreesPrograms = '.json_encode($expected).';', 'before');
    Functions\expect('wp_set_script_translations')
        ->once()
        ->with(Block::EDITOR_HANDLE, 'uamswp-degrees-programs', dirname(UAMSWP_DEGREES_PROGRAMS_FILE).'/languages');

    Block::editor_data();
});

it('shows an editor why the block is empty', function (array $attributes, string $message): void {
    uamswp_dp_fixture_styles();

    expect(Block::render($attributes))->toBe(uamswp_dp_notice($message));
})->with([
    'no table chosen' => [['displayStyle' => 'cards'], 'Choose a TablePress table in the Degrees and Programs block settings.'],
    'a table ID that is not text' => [['tableId' => ['7']], 'Choose a TablePress table in the Degrees and Programs block settings.'],
    'a table that cannot be loaded' => [['tableId' => '99'], 'TablePress table 99 could not be loaded. It may have been deleted.'],
    'a table with no program name column' => [['tableId' => '8'], 'This table has no program name column. Choose the column that holds the program names under Columns in the block settings.'],
    'a name column set to another role' => [['tableId' => '7', 'columns' => ['programname' => 'hidden']], 'This table has no program name column. Choose the column that holds the program names under Columns in the block settings.'],
    'a style whose template is missing' => [['tableId' => '7', 'displayStyle' => 'missing'], 'The chosen display style\'s template is missing.'],
]);

it('shows an editor that TablePress is needed', function (): void {
    uamswp_dp_tablepress_remove();

    expect(Block::render(['tableId' => '7']))
        ->toBe(uamswp_dp_notice('The Degrees and Programs block needs the TablePress plugin to be active.'));
});

it('shows a visitor nothing when the block cannot render', function (): void {
    Functions\when('current_user_can')->alias(static fn (string $capability): bool => $capability !== 'edit_posts');
    uamswp_dp_tablepress_remove();

    expect(Block::render(['tableId' => '7']))->toBe('');
});

it('hands the template the programs, columns, filters and settings', function (): void {
    uamswp_dp_fixture_styles();

    $view = uamswp_dp_render_view(['tableId' => '7', 'heading' => '  Our programs  ', 'headingLevel' => 3, 'showFilters' => false]);

    expect($view)->toBe([
        'template' => 'dump-view.php',
        'view' => [
            'id' => 'uamswp-dp-1',
            'programs' => ['Nursing (BSN)', 'Pharmacy (PharmD)'],
            'columns' => [
                ['key' => 'programname', 'label' => 'Program Name', 'index' => 0, 'role' => 'name'],
                ['key' => 'credential', 'label' => 'Credential', 'index' => 1, 'role' => 'credential'],
                ['key' => 'programlevel', 'label' => 'Program Level', 'index' => 2, 'role' => 'filter'],
                ['key' => 'college', 'label' => 'College', 'index' => 3, 'role' => 'college'],
                ['key' => 'online', 'label' => 'Online', 'index' => 4, 'role' => 'option'],
            ],
            'groups' => [
                ['id' => 'college', 'label' => 'College', 'control' => 'select', 'source' => 'college', 'key' => '', 'choices' => ['College of Nursing', 'College of Pharmacy']],
                ['id' => 'f-programlevel', 'label' => 'Program Level', 'control' => 'checkbox', 'source' => 'values', 'key' => 'programlevel', 'choices' => ['Undergraduate', 'Professional']],
            ],
            'options_label' => 'Format',
            'group_by' => '',
            'accents' => ['College of Nursing' => 1, 'College of Pharmacy' => 2],
            'heading' => 'Our programs',
            'heading_level' => 3,
            'hide_heading' => false,
            'description' => '',
            'background' => 'bg-auto',
            'on_color' => false,
            'more' => null,
            'theme_buttons' => false,
            'show_filters' => false,
            'wrapper_attributes' => 'class="wp-block uamswp-dp uams-module alignfull bg-auto" aria-labelledby="uamswp-dp-1-heading"',
        ],
    ]);
});

it('applies the column roles an editor chose', function (): void {
    uamswp_dp_fixture_styles();

    $view = uamswp_dp_render_view(['tableId' => '7', 'columns' => ['programlevel' => 'fact', 'college' => 'hidden']])['view'];

    expect($view['groups'])->toBe([])
        ->and(array_column($view['columns'], 'role', 'key'))->toBe(['programname' => 'name', 'credential' => 'credential', 'programlevel' => 'fact', 'college' => 'hidden', 'online' => 'option']);
});

it('reads the grouping column, defaulting to none', function (mixed $group_by, string $expected): void {
    uamswp_dp_fixture_styles();
    $attributes = $group_by === null ? ['tableId' => '7'] : ['tableId' => '7', 'groupBy' => $group_by];

    expect(uamswp_dp_render_view($attributes)['view']['group_by'])->toBe($expected);
})->with([
    'missing' => [null, ''],
    'not text' => [['level'], ''],
    'chosen' => ['programlevel', 'programlevel'],
]);

it('ignores column roles that are not a list', function (): void {
    uamswp_dp_fixture_styles();

    expect(array_column(uamswp_dp_render_view(['tableId' => '7', 'columns' => 'college=hidden'])['view']['columns'], 'role', 'key')['college'])->toBe('college');
});

it('names the yes/no options group as the editor chose, or Format', function (mixed $label, string $expected): void {
    uamswp_dp_fixture_styles();
    $attributes = $label === null ? ['tableId' => '7'] : ['tableId' => '7', 'optionsLabel' => $label];

    expect(uamswp_dp_render_view($attributes)['view']['options_label'])->toBe($expected);
})->with([
    'missing' => [null, 'Format'],
    'blank' => ['   ', 'Format'],
    'not text' => [['Delivery'], 'Format'],
    'chosen' => ['  Delivery  ', 'Delivery'],
]);

it('reads a numeric table ID', function (): void {
    uamswp_dp_fixture_styles();

    expect(uamswp_dp_render_view(['tableId' => 7])['view']['programs'])->toBe(['Nursing (BSN)', 'Pharmacy (PharmD)']);
});

it('uses the chosen style, and the cards style when none is chosen', function (array $attributes, string $template): void {
    uamswp_dp_fixture_styles();

    expect(uamswp_dp_render_view(['tableId' => '7'] + $attributes)['template'])->toBe($template);
})->with([
    'another style' => [['displayStyle' => 'other'], 'dump-view-other.php'],
    'no style' => [[], 'dump-view.php'],
    'a style that is not text' => [['displayStyle' => 5], 'dump-view.php'],
]);

it('requires a heading, falling back to a hidden "Programs"', function (mixed $heading, string $expected, bool $hidden): void {
    uamswp_dp_fixture_styles();
    $attributes = $heading === null ? ['tableId' => '7'] : ['tableId' => '7', 'heading' => $heading];
    $view = uamswp_dp_render_view($attributes)['view'];

    expect($view['heading'])->toBe($expected)
        ->and($view['hide_heading'])->toBe($hidden);
})->with([
    'missing' => [null, 'Programs', true],
    'blank' => ['   ', 'Programs', true],
    'not text' => [['Nursing'], 'Programs', true],
    'set' => ['Graduate programs', 'Graduate programs', false],
]);

it('hides the heading only when the setting is exactly on', function (mixed $setting, bool $expected): void {
    uamswp_dp_fixture_styles();
    $attributes = ['tableId' => '7', 'heading' => 'Graduate programs'] + ($setting === null ? [] : ['hideHeading' => $setting]);

    expect(uamswp_dp_render_view($attributes)['view']['hide_heading'])->toBe($expected);
})->with([
    'missing' => [null, false],
    'on' => [true, true],
    'off' => [false, false],
    'a truthy value that is not true' => ['yes', false],
]);

it('reads the description, trimmed', function (mixed $description, string $expected): void {
    uamswp_dp_fixture_styles();
    $attributes = $description === null ? ['tableId' => '7'] : ['tableId' => '7', 'description' => $description];

    expect(uamswp_dp_render_view($attributes)['view']['description'])->toBe($expected);
})->with([
    'missing' => [null, ''],
    'not text' => [['Find a program'], ''],
    'set' => ['  Find a program.  ', 'Find a program.'],
]);

it('wraps the block in a full-width UAMS module with the chosen background', function (mixed $background, string $expected, string $classes): void {
    uamswp_dp_fixture_styles();
    $attributes = $background === null ? ['tableId' => '7'] : ['tableId' => '7', 'backgroundColor' => $background];
    $view = uamswp_dp_render_view($attributes)['view'];

    expect($view['background'])->toBe($expected)
        ->and($view['wrapper_attributes'])->toBe('class="wp-block uamswp-dp uams-module alignfull '.$classes.'" aria-labelledby="uamswp-dp-1-heading"');
})->with([
    'missing' => [null, 'bg-auto', 'bg-auto'],
    'a vivid color, with the default Band color panels' => ['bg-teal', 'bg-teal', 'bg-teal uamswp-dp--panels-band'],
    'not offered' => ['bg-purple', 'bg-auto', 'bg-auto'],
]);

it('styles the panels on a vivid background only, and not with the white panel', function (string $background, mixed $panels, string $classes, bool $on_color): void {
    uamswp_dp_fixture_styles();
    $attributes = ['tableId' => '7', 'backgroundColor' => $background] + ($panels === null ? [] : ['panelStyle' => $panels]);
    $view = uamswp_dp_render_view($attributes)['view'];

    expect($view['wrapper_attributes'])->toBe('class="wp-block uamswp-dp uams-module alignfull '.$classes.'" aria-labelledby="uamswp-dp-1-heading"')
        ->and($view['on_color'])->toBe($on_color);
})->with([
    'Darker shade on Orange' => ['bg-orange', 'shade', 'bg-orange uamswp-dp--panels-shade', true],
    'Band color on Black' => ['bg-black', 'band', 'bg-black uamswp-dp--panels-band', true],
    'White panel on Red' => ['bg-red', 'white', 'bg-red', false],
    'a style not offered, on Blue' => ['bg-blue', 'glass', 'bg-blue uamswp-dp--panels-band', true],
    'Darker shade on Gray, a light background' => ['bg-gray', 'shade', 'bg-gray', false],
    'Band color on Auto' => ['bg-auto', 'band', 'bg-auto', false],
]);

it('turns the outlines off only when the setting is exactly off', function (mixed $outlines, string $classes): void {
    uamswp_dp_fixture_styles();
    $attributes = ['tableId' => '7'] + ($outlines === null ? [] : ['outlines' => $outlines]);

    expect(uamswp_dp_render_view($attributes)['view']['wrapper_attributes'])
        ->toBe('class="wp-block uamswp-dp uams-module alignfull '.$classes.'" aria-labelledby="uamswp-dp-1-heading"');
})->with([
    'missing' => [null, 'bg-auto'],
    'on' => [true, 'bg-auto'],
    'off' => [false, 'bg-auto uamswp-dp--no-outlines'],
    'a falsy value that is not false' => [0, 'bg-auto'],
]);

it('gives the module the anchor as its ID', function (mixed $anchor, string $id): void {
    uamswp_dp_fixture_styles();

    expect(uamswp_dp_render_view(['tableId' => '7', 'anchor' => $anchor])['view']['wrapper_attributes'])
        ->toBe('class="wp-block uamswp-dp uams-module alignfull bg-auto" aria-labelledby="uamswp-dp-1-heading"'.$id);
})->with([
    'set' => ['graduate-programs', ' id="graduate-programs"'],
    'with characters an ID cannot hold' => ['grad "programs"', ' id="gradprograms"'],
    'empty' => ['', ''],
    'nothing left once cleaned' => ['"!"', ''],
    'not text' => [['programs'], ''],
]);

it('hands the template the link to more', function (): void {
    uamswp_dp_fixture_styles();
    Functions\when('esc_url_raw')->returnArg();

    expect(uamswp_dp_render_view(['tableId' => '7', 'showMore' => true, 'moreText' => 'Explore all programs', 'moreUrl' => 'https://example.test/'])['view']['more'])
        ->toBe(['intro' => '', 'text' => 'Explore all programs', 'url' => 'https://example.test/', 'description' => '']);
});

it('keeps the heading level between 2 and 5', function (mixed $level, int $expected): void {
    uamswp_dp_fixture_styles();
    $attributes = $level === null ? ['tableId' => '7'] : ['tableId' => '7', 'headingLevel' => $level];

    expect(uamswp_dp_render_view($attributes)['view']['heading_level'])->toBe($expected);
})->with([
    'missing' => [null, 2],
    'not a number' => ['high', 2],
    'a numeric string' => ['4', 4],
    'below the range' => [1, 2],
    'the bottom of the range' => [2, 2],
    'the top of the range' => [5, 5],
    'above the range' => [9, 5],
]);

it('shows filters unless they are turned off', function (mixed $setting, bool $expected): void {
    uamswp_dp_fixture_styles();
    $attributes = $setting === null ? ['tableId' => '7'] : ['tableId' => '7', 'showFilters' => $setting];

    expect(uamswp_dp_render_view($attributes)['view']['show_filters'])->toBe($expected);
})->with([
    'missing' => [null, true],
    'on' => [true, true],
    'off' => [false, false],
    'a truthy value' => ['yes', true],
    'a falsy value' => [0, false],
]);

// Normalized column headers used as keys.
// cspell:ignore programname programlevel oncampus gradprograms
