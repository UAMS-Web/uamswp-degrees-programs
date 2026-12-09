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
     * @param  array<string, list<string>>  $values  The program's values in each filter and fact column, keyed by column key. A column with no value for this program is absent.
     * @param  list<string>  $options  The labels of the yes/no columns this program has a yes in, in column order.
     */
    public function __construct(
        public string $name,
        public string $credential = '',
        public string $college = '',
        public string $department = '',
        public array $values = [],
        public array $options = [],
        public string $description = '',
        public string $url = '',
        public string $keywords = '',
    ) {}

    /**
     * The name as cards and the details window show it: "Nursing (BSN)".
     */
    public function display_name(): string
    {
        return $this->credential === '' ? $this->name : $this->name.' ('.$this->credential.')';
    }

    /**
     * The program's values in one column, or none.
     *
     * @return list<string>
     */
    public function values_for(string $key): array
    {
        return $this->values[$key] ?? [];
    }

    /**
     * Everything the search box matches against, lowercased, one space between fields.
     *
     * Each field is already trimmed plain text (ProgramParser), so joining the
     * non-empty ones with single spaces leaves no doubled or edge whitespace.
     */
    public function search_text(): string
    {
        $parts = [$this->display_name(), $this->college, $this->department, $this->keywords];

        foreach ($this->values as $values) {
            $parts[] = implode(' ', $values);
        }

        $parts[] = implode(' ', $this->options);

        return mb_strtolower(implode(' ', array_filter($parts, static fn (string $part): bool => $part !== '')));
    }
}
