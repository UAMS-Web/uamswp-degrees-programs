<?php

/**
 * One program row, read from a TablePress table.
 */

declare(strict_types=1);

namespace UAMSWeb\DegreesPrograms;

defined('ABSPATH') || exit;

final class Program
{
    /** The delivery formats the template has a column for, keyed by slug. */
    public const FORMATS = [
        'on-campus' => 'On Campus',
        'online' => 'Online',
        'hybrid' => 'Hybrid',
    ];

    /**
     * @param  list<string>  $levels  Program levels, such as Undergraduate or Graduate.
     * @param  list<string>  $formats  Slugs from FORMATS.
     * @param  list<string>  $locations  Campuses or cities.
     */
    public function __construct(
        public readonly string $name,
        public readonly string $credential,
        public readonly array $levels,
        public readonly string $college,
        public readonly string $department,
        public readonly array $formats,
        public readonly array $locations,
        public readonly string $description,
        public readonly string $url,
        public readonly string $keywords,
    ) {}

    /**
     * The name as cards and the details window show it: "Nursing (BSN)".
     */
    public function display_name(): string
    {
        return $this->credential === '' ? $this->name : $this->name.' ('.$this->credential.')';
    }

    /**
     * Everything the search box matches against, lowercased.
     */
    public function search_text(): string
    {
        $parts = [$this->display_name(), $this->college, $this->department, $this->keywords, implode(' ', $this->levels), implode(' ', $this->locations)];

        return mb_strtolower(trim((string) preg_replace('/\s+/', ' ', implode(' ', $parts))));
    }
}
