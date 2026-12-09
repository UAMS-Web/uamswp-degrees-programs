<?php

/**
 * One column of a TablePress table, with the role it plays in the block.
 */

declare(strict_types=1);

namespace UAMSWeb\DegreesPrograms;

defined('ABSPATH') || exit;

final readonly class Column
{
    /** The program's name. A table needs one column with this role. */
    public const NAME = 'name';

    /** The degree or credential, shown after the name: "Nursing (BSN)". */
    public const CREDENTIAL = 'credential';

    /** The college: shown under the name, offered as a dropdown filter, and used for the card's accent color. */
    public const COLLEGE = 'college';

    /** The department, shown after the college. */
    public const DEPARTMENT = 'department';

    /** A filter group built from the column's values, which the card also shows. */
    public const FILTER = 'filter';

    /** A fact the card shows, with no filter. */
    public const FACT = 'fact';

    /** A yes/no column: each one is an option in a single shared filter group. */
    public const OPTION = 'option';

    /** The description in the details window. */
    public const DESCRIPTION = 'description';

    /** The program page address. */
    public const URL = 'url';

    /** Extra words the search box matches; never shown. */
    public const KEYWORDS = 'keywords';

    /** Not read. */
    public const HIDDEN = 'hidden';

    /**
     * @param  string  $key  The normalized header, unique within the table: the key a role override is saved under.
     * @param  string  $label  The header as plain text, used as the filter legend and the fact's term.
     * @param  int  $index  The column's position in the table.
     * @param  string  $role  One of roles().
     */
    public function __construct(
        public string $key,
        public string $label,
        public int $index,
        public string $role,
    ) {}

    /**
     * Every role, in the order the editor lists them.
     *
     * A method rather than a constant so that the list is code a test can cover.
     *
     * @return list<string>
     */
    public static function roles(): array
    {
        return [self::NAME, self::CREDENTIAL, self::COLLEGE, self::DEPARTMENT, self::FILTER, self::FACT, self::OPTION, self::DESCRIPTION, self::URL, self::KEYWORDS, self::HIDDEN];
    }

    /**
     * The roles one column at most can hold. A second column given one of these is shown as a fact instead.
     *
     * @return list<string>
     */
    public static function single_roles(): array
    {
        return [self::NAME, self::CREDENTIAL, self::COLLEGE, self::DEPARTMENT, self::DESCRIPTION, self::URL, self::KEYWORDS];
    }
}
