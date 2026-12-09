<?php

/**
 * Turns a TablePress table's cells into Program objects.
 *
 * Pure PHP with no WordPress calls, so the Unit suite covers it whole. The
 * first row is the header, and each column is found by its header text, so a
 * table whose columns were reordered still reads correctly. TablePress turns
 * bold, color and hyperlinks in an imported spreadsheet into HTML, so headers
 * and plain fields are read with their tags stripped, and a hyperlinked URL
 * cell gives up its href.
 */

declare(strict_types=1);

namespace UAMSWeb\DegreesPrograms;

defined('ABSPATH') || exit;

final class ProgramParser
{
    /**
     * Header spellings accepted for each field, already normalized (lowercase letters and digits only).
     *
     * A method rather than a constant so that the list is code a test can cover.
     *
     * @return array<string, list<string>>
     */
    public static function headers(): array
    {
        return [
            'name' => ['programname', 'program', 'name'],
            'credential' => ['credential', 'degree', 'degreetype', 'abbreviation'],
            'levels' => ['programlevel', 'level', 'levels', 'programtype', 'type'],
            'college' => ['college', 'school'],
            'department' => ['department', 'dept'],
            'on-campus' => ['oncampus'],
            'online' => ['online'],
            'hybrid' => ['hybrid'],
            'locations' => ['location', 'locations', 'campuslocation'],
            'description' => ['description', 'summary'],
            'url' => ['programpageurl', 'programpage', 'programurl', 'url', 'link'],
            'keywords' => ['searchkeywords', 'keywords', 'tags'],
        ];
    }

    /**
     * Cell values, lowercased, that mean "yes" in a format column.
     *
     * @return list<string>
     */
    public static function yes_values(): array
    {
        return ['yes', 'y', 'x', 'true', '1'];
    }

    /**
     * Read the programs out of a table.
     *
     * @param  array<int, array<int, mixed>>  $data  The table's cells, row by row, header first.
     * @param  array<int, int|string>  $row_visibility  TablePress' row visibility, 1 shown and 0 hidden, same order as $data.
     * @return array{programs: list<Program>, missing: list<string>} The programs in alphabetical order, and the required fields with no column.
     */
    public static function parse(array $data, array $row_visibility = []): array
    {
        $rows = array_values($data);

        if ($rows === []) {
            return ['programs' => [], 'missing' => ['name']];
        }

        $columns = self::map_columns(array_values($rows[0]));

        if (! isset($columns['name'])) {
            return ['programs' => [], 'missing' => ['name']];
        }

        $visibility = array_values($row_visibility);
        $programs = [];

        foreach ($rows as $index => $row) {
            if ($index === 0 || (isset($visibility[$index]) && (int) $visibility[$index] === 0)) {
                continue;
            }

            $row = array_values($row);
            $cell = static fn (string $field): string => isset($columns[$field]) ? self::to_string($row[$columns[$field]] ?? '') : '';

            $name = self::plain($cell('name'));

            if ($name === '') {
                continue;
            }

            $formats = [];

            foreach (array_keys(Program::formats()) as $format) {
                if (in_array(mb_strtolower(self::plain($cell($format))), self::yes_values(), true)) {
                    $formats[] = $format;
                }
            }

            $programs[] = new Program(
                name: $name,
                credential: self::plain($cell('credential')),
                levels: self::split(self::plain($cell('levels'))),
                college: self::plain($cell('college')),
                department: self::plain($cell('department')),
                formats: $formats,
                locations: self::split(self::plain($cell('locations'))),
                description: trim($cell('description')),
                url: self::url($cell('url')),
                keywords: self::plain($cell('keywords')),
            );
        }

        usort($programs, static fn (Program $a, Program $b): int => strnatcasecmp($a->display_name(), $b->display_name()));

        return ['programs' => $programs, 'missing' => []];
    }

    /**
     * Normalize a header cell for matching: tags and entities gone, lowercase letters and digits only.
     */
    public static function normalize_header(string $header): string
    {
        $normalized = preg_replace('/[^a-z0-9]/', '', mb_strtolower(self::plain($header)));

        // preg_replace() returns null only on a PCRE error, which this fixed pattern on plain text cannot raise.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        return $normalized ?? '';
    }

    /**
     * Map each known field to its column index. The first column that matches a field wins.
     *
     * @param  list<mixed>  $header
     * @return array<string, int>
     */
    private static function map_columns(array $header): array
    {
        $fields = [];

        foreach (self::headers() as $field => $spellings) {
            foreach ($spellings as $spelling) {
                $fields[$spelling] = $field;
            }
        }

        $columns = [];

        foreach ($header as $index => $text) {
            $field = $fields[self::normalize_header(self::to_string($text))] ?? null;

            if ($field !== null && ! isset($columns[$field])) {
                $columns[$field] = $index;
            }
        }

        return $columns;
    }

    /**
     * Plain text: tags stripped, entities decoded, whitespace collapsed.
     */
    private static function plain(string $value): string
    {
        $text = html_entity_decode(strip_tags($value), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        // preg_replace() returns null only on a PCRE error: here, invalid UTF-8, which a TablePress table cannot hold.
        // @pest-mutate-ignore: EmptyStringToNotEmpty
        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    /**
     * Split a plain-text list cell on commas or semicolons, dropping empty and repeated items.
     *
     * The cell is already plain(): trimmed, with line breaks folded to spaces, so the
     * separator pattern's own whitespace is all the trimming the items need.
     *
     * @return list<string>
     */
    private static function split(string $value): array
    {
        $parts = preg_split('/\s*[,;]\s*/', $value) ?: [];

        return array_values(array_unique(array_filter($parts, static fn (string $part): bool => $part !== '')));
    }

    /**
     * The address in a URL cell: the href of a link TablePress made from an Excel hyperlink, or the cell's text.
     * Only http(s) and site-relative addresses are kept.
     */
    private static function url(string $value): string
    {
        if (preg_match('/<a\s[^>]*href\s*=\s*(["\'])(.*?)\1/i', $value, $match) === 1) {
            $value = $match[2];
        }

        $url = self::plain($value);

        return preg_match('#^(https?://|/(?!/))#i', $url) === 1 ? $url : '';
    }

    /**
     * A cell as a string. TablePress stores strings, but a filter could hand over a number.
     */
    private static function to_string(mixed $value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }
}

// The normalized header spellings: column names from the Excel template with case, spaces and punctuation removed.
// cspell:ignore programname degreetype programlevel programtype oncampus campuslocation programpageurl programpage programurl searchkeywords
