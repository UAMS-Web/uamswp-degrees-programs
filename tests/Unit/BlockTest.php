<?php

/**
 * UAMSWeb\DegreesPrograms\Block, with WordPress mocked and TablePress replaced by its double.
 *
 * Rendering uses a fixture style template that prints the view it receives, so these
 * tests check what Block::render() hands a template. The cards template's own markup
 * is checked end to end against a WordPress site.
 *
 * @see includes/Block.php
 * @see tests/fixtures/dump-view.php
 */

declare(strict_types=1);

use Brain\Monkey\Filters;
use Brain\Monkey\Functions;
use UAMSWeb\DegreesPrograms\Block;
use UAMSWeb\DegreesPrograms\Program;

require_once __DIR__.'/../Doubles/tablepress-helpers.php';

/**
 * A program with only the fields the facet tests read.
 *
 * @param  list<string>  $levels
 * @param  list<string>  $formats
 */
function uamswp_dp_program(string $name, array $levels = [], string $college = '', array $formats = []): Program
{
    return new Program($name, '', $levels, $college, '', $formats, [], '', '', '');
}

/**
 * Route the cards style, and an "other" style, to the fixture templates.
 */
function uamswp_dp_fixture_styles(): void
{
    $fixtures = dirname(__DIR__).'/fixtures';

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
    Functions\when('get_block_wrapper_attributes')->alias(static fn (array $extra): string => 'class="wp-block '.$extra['class'].'"');
});

afterEach(function (): void {
    uamswp_dp_tablepress_remove();
});

it('orders levels by the set order, then any others alphabetically', function (): void {
    $facets = Block::facets([
        uamswp_dp_program('A', ['Residency', 'Certificate']),
        uamswp_dp_program('B', ['Professional', 'Graduate']),
        uamswp_dp_program('C', ['Fellowship', 'Undergraduate', 'Graduate']),
    ]);

    expect(Block::level_order())->toBe(['Undergraduate', 'Graduate', 'Professional', 'Certificate'])
        ->and($facets['levels'])->toBe(['Undergraduate', 'Graduate', 'Professional', 'Certificate', 'Fellowship', 'Residency']);
});

it('lists colleges once each, naturally and without regard to case, and leaves out blanks', function (): void {
    $facets = Block::facets([
        uamswp_dp_program('A', [], 'b College'),
        uamswp_dp_program('B', [], ''),
        uamswp_dp_program('C', [], 'College 10'),
        uamswp_dp_program('D', [], 'College 9'),
        uamswp_dp_program('E', [], 'b College'),
        uamswp_dp_program('F', [], 'a College'),
    ]);

    expect($facets['colleges'])->toBe(['a College', 'b College', 'College 9', 'College 10']);
});

it('lists formats in the template column order, only those in use', function (): void {
    $facets = Block::facets([
        uamswp_dp_program('A', [], '', ['hybrid']),
        uamswp_dp_program('B', [], '', ['on-campus', 'hybrid']),
    ]);

    expect($facets['formats'])->toBe(['on-campus', 'hybrid']);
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
    'a table with no program name column' => [['tableId' => '8'], 'This table has no "Program Name" column. Import the Degrees and Programs Excel template, keeping its header row.'],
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

it('hands the template the programs, filters and settings', function (): void {
    uamswp_dp_fixture_styles();

    expect(uamswp_dp_render_view(['tableId' => '7', 'heading' => '  Our programs  ', 'headingLevel' => 3, 'showFilters' => false]))->toBe([
        'template' => 'dump-view.php',
        'view' => [
            'id' => 'uamswp-dp-1',
            'programs' => ['Nursing (BSN)', 'Pharmacy (PharmD)'],
            'facets' => [
                'levels' => ['Undergraduate', 'Professional'],
                'colleges' => ['College of Nursing', 'College of Pharmacy'],
                'formats' => ['online'],
            ],
            'accents' => ['College of Nursing' => 1, 'College of Pharmacy' => 2],
            'heading' => 'Our programs',
            'heading_level' => 3,
            'show_filters' => false,
            'wrapper_attributes' => 'class="wp-block uamswp-dp"',
        ],
    ]);
});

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

it('reads the heading, defaulting to none', function (mixed $heading, string $expected): void {
    uamswp_dp_fixture_styles();
    $attributes = $heading === null ? ['tableId' => '7'] : ['tableId' => '7', 'heading' => $heading];

    expect(uamswp_dp_render_view($attributes)['view']['heading'])->toBe($expected);
})->with([
    'missing' => [null, ''],
    'not text' => [['Programs'], ''],
]);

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
