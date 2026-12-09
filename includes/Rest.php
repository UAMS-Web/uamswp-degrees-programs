<?php

/**
 * The REST route the editor's Columns panel reads a table's columns from.
 *
 * GET /wp-json/uamswp-degrees-programs/v1/tables/{id}/columns returns each
 * column's key, header text and default role, for people who can edit posts.
 */

declare(strict_types=1);

namespace UAMSWeb\DegreesPrograms;

defined('ABSPATH') || exit;

final class Rest
{
    /** The route namespace. */
    public const NAMESPACE = 'uamswp-degrees-programs/v1';

    /**
     * Register the route.
     */
    public static function routes(): void
    {
        register_rest_route(self::NAMESPACE, '/tables/(?P<id>[A-Za-z0-9_-]+)/columns', [
            'methods' => 'GET',
            'callback' => [self::class, 'columns'],
            'permission_callback' => [self::class, 'can_read'],
        ]);
    }

    /**
     * Only people who can edit posts, and so add the block, may read a table's columns.
     */
    public static function can_read(): bool
    {
        return current_user_can('edit_posts');
    }

    /**
     * A table's columns, each with the role it gets when no editor has chosen one.
     *
     * @param  \ArrayAccess<string, mixed>  $request  The WP_REST_Request, read for its `id` route parameter.
     * @return array{columns: list<array{key: string, label: string, role: string}>}|\WP_Error
     */
    public static function columns(\ArrayAccess $request): array|\WP_Error
    {
        $id = $request['id'] ?? null;
        $table = is_string($id) ? TablePressSource::load($id) : null;

        if ($table === null) {
            return new \WP_Error('uamswp_dp_no_table', __('That TablePress table could not be loaded.', 'uamswp-degrees-programs'), ['status' => 404]);
        }

        $columns = ProgramParser::parse($table['data'], $table['rows'])['columns'];

        return [
            'columns' => array_map(static fn (Column $column): array => ['key' => $column->key, 'label' => $column->label, 'role' => $column->role], $columns),
        ];
    }
}
