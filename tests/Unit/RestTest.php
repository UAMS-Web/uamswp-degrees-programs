<?php

/**
 * UAMSWeb\DegreesPrograms\Rest, with WordPress mocked and TablePress replaced by its double.
 *
 * @see includes/Rest.php
 */

declare(strict_types=1);

use Brain\Monkey\Functions;
use UAMSWeb\DegreesPrograms\Rest;

require_once __DIR__.'/Doubles/tablepress-helpers.php';

/**
 * A request carrying route parameters, as WP_REST_Request does through ArrayAccess.
 *
 * @param  array<string, mixed>  $params
 * @return ArrayObject<string, mixed>
 */
function uamswp_dp_request(array $params): ArrayObject
{
    return new ArrayObject($params);
}

beforeEach(function (): void {
    uamswp_dp_tablepress_install([
        '7' => [
            'name' => 'Programs',
            'data' => [['Program Name', 'Pace', 'Online'], ['Nursing', 'Full-time', 'Yes'], ['Pharmacy', 'Full-time', '']],
            'visibility' => ['rows' => [1, 1, 1]],
        ],
    ]);

    Functions\when('is_wp_error')->alias(static fn (mixed $value): bool => $value instanceof WP_Error);
    Functions\when('__')->returnArg();
});

afterEach(function (): void {
    uamswp_dp_tablepress_remove();
});

it('registers the columns route, for people who can edit posts', function (): void {
    Functions\expect('register_rest_route')
        ->once()
        ->with('uamswp-degrees-programs/v1', '/tables/(?P<id>[A-Za-z0-9_-]+)/columns', [
            'methods' => 'GET',
            'callback' => [Rest::class, 'columns'],
            'permission_callback' => [Rest::class, 'can_read'],
        ]);

    Rest::routes();
});

it('lets in only people who can edit posts', function (bool $can): void {
    Functions\expect('current_user_can')->once()->with('edit_posts')->andReturn($can);

    expect(Rest::can_read())->toBe($can);
})->with([true, false]);

it('returns each column with its default role', function (): void {
    expect(Rest::columns(uamswp_dp_request(['id' => '7'])))->toBe([
        'columns' => [
            ['key' => 'programname', 'label' => 'Program Name', 'role' => 'name'],
            ['key' => 'pace', 'label' => 'Pace', 'role' => 'filter'],
            ['key' => 'online', 'label' => 'Online', 'role' => 'option'],
        ],
    ]);
});

it('answers not found for a table that cannot be loaded', function (array $params): void {
    $error = Rest::columns(uamswp_dp_request($params));

    expect($error)->toBeInstanceOf(WP_Error::class);
    assert($error instanceof WP_Error);

    expect([$error->get_error_code(), $error->get_error_message(), $error->get_error_data()])->toBe(['uamswp_dp_no_table', 'That TablePress table could not be loaded.', ['status' => 404]]);
})->with([
    'no such table' => [['id' => '99']],
    'no ID' => [[]],
    'an ID that is not text' => [['id' => 7]],
]);

it('names its namespace', function (): void {
    expect(Rest::NAMESPACE)->toBe('uamswp-degrees-programs/v1');
});

// A normalized column header used as a key.
// cspell:ignore programname
