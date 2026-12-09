<?php

/**
 * UAMSWeb\DegreesPrograms\Block: the pure helpers and the notices, with WordPress mocked.
 *
 * Rendering against a real TablePress table is covered by the end-to-end check.
 *
 * @see includes/Block.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use UAMSWeb\DegreesPrograms\Block;
use UAMSWeb\DegreesPrograms\Program;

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

it('lists levels in the set order, then any others alphabetically', function (): void {
    $facets = Block::facets([
        uamswp_dp_program('A', ['Residency', 'Graduate']),
        uamswp_dp_program('B', ['Undergraduate', 'Certificate']),
        uamswp_dp_program('C', ['Fellowship', 'Graduate']),
    ]);

    expect($facets['levels'])->toBe(['Undergraduate', 'Graduate', 'Certificate', 'Fellowship', 'Residency']);
});

it('lists colleges once each, alphabetically, and leaves out blanks', function (): void {
    $facets = Block::facets([
        uamswp_dp_program('A', [], 'College of Pharmacy'),
        uamswp_dp_program('B', [], ''),
        uamswp_dp_program('C', [], 'College of Medicine'),
        uamswp_dp_program('D', [], 'College of Pharmacy'),
    ]);

    expect($facets['colleges'])->toBe(['College of Medicine', 'College of Pharmacy']);
});

it('lists formats in the template column order, only those in use', function (): void {
    $facets = Block::facets([
        uamswp_dp_program('A', [], '', ['hybrid']),
        uamswp_dp_program('B', [], '', ['on-campus', 'hybrid']),
    ]);

    expect($facets['formats'])->toBe(['on-campus', 'hybrid']);
});

it('cycles the accent colors through the colleges', function (): void {
    $colleges = array_map(static fn (int $n): string => 'College '.$n, range(1, Block::ACCENTS + 2));
    $accents = Block::accents($colleges);

    expect($accents['College 1'])->toBe(1)
        ->and($accents['College '.Block::ACCENTS])->toBe(Block::ACCENTS)
        ->and($accents['College '.(Block::ACCENTS + 1)])->toBe(1)
        ->and($accents['College '.(Block::ACCENTS + 2)])->toBe(2);
});

it('shows editors a notice when TablePress is not active', function (): void {
    Functions\when('sanitize_text_field')->returnArg();
    Functions\when('current_user_can')->justReturn(true);
    Functions\when('__')->returnArg();
    Functions\when('esc_html')->returnArg();

    expect(Block::render(['tableId' => '1']))
        ->toContain('needs the TablePress plugin')
        ->toContain('role="note"');
});

it('shows visitors nothing when TablePress is not active', function (): void {
    Functions\when('sanitize_text_field')->returnArg();
    Functions\when('current_user_can')->justReturn(false);
    Functions\when('__')->returnArg();

    expect(Block::render(['tableId' => '1']))->toBe('');
});
