<?php

/**
 * One program row, read from a TablePress table.
 */

declare(strict_types=1);

namespace UAMSWeb\DegreesPrograms;

defined('ABSPATH') || exit;

final readonly class Program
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
