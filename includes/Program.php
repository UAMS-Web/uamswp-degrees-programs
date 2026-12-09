<?php

/**
 * One program row, read from a TablePress table.
 */

declare(strict_types=1);

namespace UAMSWeb\DegreesPrograms;

defined('ABSPATH') || exit;

final readonly class Program
{
    /**
     * @param  list<string>  $levels  Program levels, such as Undergraduate or Graduate.
     * @param  list<string>  $formats  Slugs from formats().
     * @param  list<string>  $locations  Campuses or cities.
     */
    public function __construct(
        public string $name,
        public string $credential,
        public array $levels,
        public string $college,
        public string $department,
        public array $formats,
        public array $locations,
        public string $description,
        public string $url,
        public string $keywords,
    ) {}

    /**
     * The delivery formats the template has a column for, keyed by slug, in column order.
     *
     * A method rather than a constant so that the list is code a test can cover.
     *
     * @return array<string, string>
     */
    public static function formats(): array
    {
        return [
            'on-campus' => 'On Campus',
            'online' => 'Online',
            'hybrid' => 'Hybrid',
        ];
    }

    /**
     * The name as cards and the details window show it: "Nursing (BSN)".
     */
    public function display_name(): string
    {
        return $this->credential === '' ? $this->name : $this->name.' ('.$this->credential.')';
    }

    /**
     * Everything the search box matches against, lowercased, one space between fields.
     *
     * Each field is already trimmed plain text (ProgramParser), so joining the
     * non-empty ones with single spaces leaves no doubled or edge whitespace.
     */
    public function search_text(): string
    {
        $parts = [$this->display_name(), $this->college, $this->department, $this->keywords, implode(' ', $this->levels), implode(' ', $this->locations)];

        return mb_strtolower(implode(' ', array_filter($parts, static fn (string $part): bool => $part !== '')));
    }
}
